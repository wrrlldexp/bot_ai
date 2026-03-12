<?php

$result = array();

$result['gridOrder'] = $db->where('id', intval($_GET['id']))->getOne('gridOrders');

if (empty($result['gridOrder'])) {
    exit('Такая сетка не найдена');
}

$result['setting'] = $db->where('id', $result['gridOrder']['settingId'])->getOne('setting');
$result['orders']  = $db->where('gridOrderId', $result['gridOrder']['id'])->orderBy('pricePay', 'desc')->get('orderItems');

if ( ! empty($_POST['clickButtonActive'])) {
    if( ! empty($_POST['start'])) {
        $db->where('id', $result['gridOrder']['id']);
        $db->update('gridOrders', array(
            'timeStart' => time(),
            'active'    => 1,
        ));
        $db->where('gridOrderId', $result['gridOrder']['id']);
        $db->update('orderItems', array(
            'course' => 'wait',
        ));

        if ($result['gridOrder']['strategy'] == 5 ||
            $result['gridOrder']['strategy'] == 6 ||
            $result['gridOrder']['strategy'] == 7
        ) {
            sleep(5);
        }

        sendSocketNew(array(
            'subscriber' => 'base',
            'data' => array(
                'command' => 'grid_active',
                'id'      => $result['gridOrder']['id'],
            ),
            'reply' => false,
        ));
    }

    if ( ! empty($_POST['stop'])) {
        $db->where('id', $result['gridOrder']['id']);
        $db->update('gridOrders', array(
            'timeWork'  => time() - $result['gridOrder']['timeStart'],
            'timeStart' => 0,
            'active'    => 0,
        ));
        $db->where('gridOrderId', $result['gridOrder']['id']);
        $db->update('orderItems', array(
            'course' => 'remove',
        ));

        sendSocketNew(array(
            'subscriber' => 'base',
            'data' => array(
                'command' => 'grid_unactive',
                'id'      => $result['gridOrder']['id'],
            ),
            'reply' => false,
        ));
    }

    if ( ! empty($_POST['remove'])) {
        $error = false;

        // ордер должен быть неактивным
        $itemGrid = $db->where('id', $result['gridOrder']['id'])->getOne('gridOrders', array('id', 'active'));

        if ($itemGrid['active'] != 0) {
            $error = true;
        }

        // все позиции по нему должны быть со статусом 'unactive'
        $items = $db->where('gridOrderId', $result['gridOrder']['id'])->get('orderItems');
        foreach ($items as $item) {
            if ($item['course'] != 'unactive') {
                $error = true;
            }
        }

        if (false == $error) {
            $db->where('id', $result['gridOrder']['id'])->delete('gridOrders');
            $db->where('gridOrderId', $result['gridOrder']['id'])->delete('orderItems');
        }

        header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=orders-grid-list');
        exit;
    }

    header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=orders-grid-show&id='.$result['gridOrder']['id']);
    exit;
}

$result['showButton'] = array(
    'start'  => false,
    'stop'   => false,
    'remove' => false,
);

// если сетка не активна - показать кнопку активировать
if (empty($result['gridOrder']['active'])) {
    $result['showButton']['start']  = true;
    $result['showButton']['remove'] = true;
} else {
    $result['showButton']['stop'] = true;
}

$strategies = array(
    1 => 'Простая',
    2 => 'Капитализация',
    3 => 'Реверс',
    4 => 'Реверс + Капитализация',
    5 => 'Адаптивная',
    6 => 'Адаптивная + Капитализация',
    7 => 'Адаптивная №2',
);

$totalCountComplete = 0;
$totalAdaptive = 0;

foreach ($result['orders'] as $order) {
    $totalCountComplete += $order['count_complete'];
    if ($order['id'] >= $result['gridOrder']['adaptiveGridBottom'] && $order['id'] <= $result['gridOrder']['adaptiveGridTop']) {
        if ($order['amount'] + $order['prepay'] > $result['gridOrder']['amount']) {
            $totalAdaptive += 1;
        }
    }
}

$profit = 0.00000000;
foreach ($result['orders'] as $orderItem) {
    $profit += $orderItem['profit'];
}

$course = \botMoney\get('btc');
$avgCourse = ($course['buy'] + $course['sell']) / 2;

$currentOrderItemIds = array();

foreach ($result['orders'] as $_orderItem) {
    if ($_orderItem['pricePay']  < $avgCourse &&
        $_orderItem['priceSell'] > $avgCourse
    ) {
        $currentOrderItemIds[] = $_orderItem['id'];
    }
}

$timeWork = $result['gridOrder']['timeWork'];
if ($result['gridOrder']['timeStart'] > 0) {
    $timeWork = $timeWork + (time() - $result['gridOrder']['timeStart']);
}

$timeWorkH = $timeWork / 86400;
$timeWorkH = floor($timeWork / 3600);
$timeWork -= $timeWorkH * 3600;
$timeWorkM = floor($timeWork / 60);


function numEnding($number, $titles)
{
    $cases = array(2, 0, 1, 1, 1, 2);
    return $titles[($number % 100 > 4 && $number % 100 < 20) ? 2 : $cases[min($number % 10, 5)]];
}


$netAssetNow   = $db->where('gridId', $result['gridOrder']['id'])->orderBy('time', 'desc')->getValue('statistics', 'netAsset');
$netAssetStrat = $db->where('gridId', $result['gridOrder']['id'])->orderBy('time', 'asc') ->getValue('statistics', 'netAsset');

$earnings = intval(($netAssetNow / ($netAssetStrat / 100) - 100) * pow(10, 1)) / pow(10, 1);
$earningsPerDay  = null;
$earningsPerHour = null;

if ($timeWorkH >= 24) {
    $netAssetPerDayStatistic  = $db->where('gridId', $result['gridOrder']['id'])
        ->where('time', array(time() - 86400 - 60, time() - 86400 + 60), 'BETWEEN')->getOne('statistics');
        
    $earningsPerDay = intval(($netAssetNow / ($netAssetPerDayStatistic['netAsset'] / 100) - 100) * pow(10, 1)) / pow(10, 1);
}
if ($timeWorkH >= 1) {
    $netAssetPerHourStatistic = $db->where('gridId', $result['gridOrder']['id'])
        ->where('time', array(time() - 3600 - 60, time() - 3600 + 60), 'BETWEEN')->getOne('statistics');

    $earningsPerHour = intval(($netAssetNow / ($netAssetPerHourStatistic['netAsset'] / 100) - 100) * pow(10, 1)) / pow(10, 1);
}

?>
<style>
.table > thead > tr > td.danger,
.table > tbody > tr > td.danger,
.table > tfoot > tr > td.danger,
.table > thead > tr > th.danger,
.table > tbody > tr > th.danger,
.table > tfoot > tr > th.danger,
.table > thead > tr.danger > td,
.table > tbody > tr.danger > td,
.table > tfoot > tr.danger > td,
.table > thead > tr.danger > th,
.table > tbody > tr.danger > th,
.table > tfoot > tr.danger > th {
    background-color: #FCE8E8;
}

.table > thead > tr > td.warning,
.table > tbody > tr > td.warning,
.table > tfoot > tr > td.warning,
.table > thead > tr > th.warning,
.table > tbody > tr > th.warning,
.table > tfoot > tr > th.warning,
.table > thead > tr.warning > td,
.table > tbody > tr.warning > td,
.table > tfoot > tr.warning > td,
.table > thead > tr.warning > th,
.table > tbody > tr.warning > th,
.table > tfoot > tr.warning > th {
    background-color: #FFFBE6;
}
</style>
<script src="https://www.amcharts.com/lib/3/amcharts.js"></script>
<script src="https://www.amcharts.com/lib/3/serial.js"></script>
<script src="https://www.amcharts.com/lib/3/themes/light.js"></script>
<script>
    var chart;

    AmCharts.ready(function () {
        chart = new AmCharts.AmSerialChart(AmCharts.themes.light);
        chart.mouseWheelZoomEnabled = true;
        chart.synchronizeGrid = true;
        chart.categoryField = "date";

        $.getJSON('http://<?= $_SERVER['HTTP_HOST'] ?>/admin/ajax.php?get=statisticForGrid&id=<?= $result['gridOrder']['id'] ?>', function (data) {
            chart.dataProvider = data;   
            chart.validateData();
        });

        var categoryAxis = chart.categoryAxis;
        categoryAxis.parseDates = true;
        categoryAxis.minPeriod = "mm";
        categoryAxis.minorGridEnabled = true;
        categoryAxis.axisColor = "#DADADA";
        categoryAxis.twoLineMode = true;
        categoryAxis.dateFormats = [{
            period: 'fff',
            format: 'JJ:NN:SS'
        }, {
            period: 'ss',
            format: 'JJ:NN:SS'
        }, {
            period: 'mm',
            format: 'JJ:NN'
        }, {
            period: 'hh',
            format: 'JJ:NN'
        }, {
            period: 'DD',
            format: 'DD'
        }, {
            period: 'WW',
            format: 'DD'
        }, {
            period: 'MM',
            format: 'MMM'
        }, {
            period: 'YYYY',
            format: 'YYYY'
        }];

        var valueAxis1 = new AmCharts.ValueAxis();
        valueAxis1.integersOnly = true;
        valueAxis1.axisColor = "#67B7DC";
        valueAxis1.gridAlpha = 0;
        valueAxis1.axisThickness = 2;
        chart.addValueAxis(valueAxis1);

        var valueAxis2 = new AmCharts.ValueAxis();
        valueAxis2.integersOnly = true;
        valueAxis2.offset = 60;
        valueAxis2.axisColor = "#FDD400";
        valueAxis2.gridAlpha = 0;
        valueAxis2.axisThickness = 2;
        chart.addValueAxis(valueAxis2);

        var valueAxis3 = new AmCharts.ValueAxis();
        valueAxis3.integersOnly = true;
        valueAxis3.position = "right";
        valueAxis3.gridAlpha = 0;
        valueAxis3.axisColor = "#84B761";
        valueAxis3.axisThickness = 2;
        chart.addValueAxis(valueAxis3);

        var valueAxis4 = new AmCharts.ValueAxis();
        valueAxis4.integersOnly = true;
        valueAxis4.position = "right";
        valueAxis4.offset = 60;
        valueAxis4.gridAlpha = 0;
        valueAxis4.axisColor = "#CC4748";
        valueAxis4.axisThickness = 2;
        chart.addValueAxis(valueAxis4);

        var graph1 = new AmCharts.AmGraph();
        graph1.valueAxis = valueAxis1;
        graph1.valueField = "course";
        graph1.title = "Курс";
        graph1.bullet = "round";
        graph1.hideBulletsCount = 30;
        graph1.bulletBorderThickness = 1;
        chart.addGraph(graph1);

        var graph2 = new AmCharts.AmGraph();
        graph2.valueAxis = valueAxis2;
        graph2.valueField = "profitMath";
        graph2.title = "Доход";
        graph2.bullet = "triangleUp";
        graph2.hideBulletsCount = 30;
        graph2.bulletBorderThickness = 1;
        chart.addGraph(graph2);

        var graph3 = new AmCharts.AmGraph();
        graph3.valueAxis = valueAxis3;
        graph3.valueField = "netAsset";
        graph3.title = "Баланс";
        graph3.bullet = "triangleDown";
        graph3.hideBulletsCount = 30;
        graph3.bulletBorderThickness = 1;
        chart.addGraph(graph3);

        var graph4 = new AmCharts.AmGraph();
        graph4.valueAxis = valueAxis4;
        graph4.valueField = "netAssetSag";
        graph4.title = "Просадка";
        graph4.bullet = "diamond";
        graph4.hideBulletsCount = 30;
        graph4.bulletBorderThickness = 1;
        chart.addGraph(graph4);

        var chartCursor = new AmCharts.ChartCursor();
        chartCursor.cursorAlpha = 0.1;
        chartCursor.fullWidth = true;
        chartCursor.categoryBalloonDateFormat = "MMM DD HH:NN, YYYY";
        chartCursor.cursorColor = "#428BCA";
        chartCursor.valueLineBalloonEnabled = true;
        chart.addChartCursor(chartCursor);

        var chartScrollbar = new AmCharts.ChartScrollbar();
        chartScrollbar.scrollbarHeight = 5;
        chartScrollbar.offset = 0;
        chart.addChartScrollbar(chartScrollbar);

        var legend = new AmCharts.AmLegend();
        legend.marginLeft = 110;
        legend.align = "left";
        legend.useGraphSettings = true;
        chart.addLegend(legend);

        chart.write("chartdiv");
    });

    function zoomChart() {
        chart.zoomToIndexes(10, 20);
    }
</script>
<div class="panel panel-default">
    <a href="#course" class="panel-heading"><i class="fa <?= $result['gridOrder']['active'] == '1' ? 'fa-play' : 'fa-stop'; ?>"></i> &nbsp; Сетка ордеров №<?= $result['gridOrder']['id'] ?></a>
    <div class="panel-body">
        <table class="table">
            <tbody>
                <tr><th width="300px" style="border-top:0px;">Номер:</th><td style="border-top:0px;"><?= $result['gridOrder']['id'] ?></td></tr>
                <tr><th>Профиль:</th><td><?= $result['setting']['name'] ?> </td></tr>
                <tr><th>Пара:</th><td>CNY / BTC</td></tr>
                <tr><th>Максимальная цена:</th><td><?= $result['gridOrder']['max'] ?> <small class="text-muted">CNY</small></td></tr>
                <tr><th>Минимальная цена:</th><td><?= $result['gridOrder']['min'] ?> <small class="text-muted">CNY</small></td></tr>
                <tr><th>Размер шага:</th><td><?= $result['gridOrder']['step'] ?> <small class="text-muted">CNY</small></td></tr>
                <tr><th>Доход с одной сделки:</th><td><?= $result['gridOrder']['profit'] ?> <small class="text-muted">CNY</small></td></tr>
                <tr><th>Размер лота:</th><td><?= rtrim(rtrim(sprintf('%.8f', $result['gridOrder']['amount']), '0'), '.') ?> <small class="text-muted">BTC</small></td></tr>
                <?php if (in_array($result['gridOrder']['strategy'], array(5, 6))) { ?>
                <tr><th>Размер авансового лота:</th><td><?= rtrim(rtrim(sprintf('%.8f', $result['gridOrder']['prepayAmount']), '0'), '.') ?> <small class="text-muted">BTC</small></td></tr>
                <?php } ?>
                <?php if (in_array($result['gridOrder']['strategy'], array(5, 6, 7))) { ?>
                <tr><th>Размер аванса:</th><td><?= $result['gridOrder']['prepayCny'] ?> <small class="text-muted">CNY</small> / <?= $result['gridOrder']['prepayBtc'] ?> <small class="text-muted">BTC</small></td></tr>
                <?php } ?>
                <tr><th>Стратегия:</th><td><?= $strategies[$result['gridOrder']['strategy']] ?></td></tr>
                <?php if (in_array($result['gridOrder']['strategy'], array(5, 6, 7))) { ?>
                <tr><th>Диапазон адаптивной сетки:</th><td><?= $result['gridOrder']['adaptiveGridTop'] - $result['gridOrder']['adaptiveGridBottom'] + 1 ?> / <?= $totalAdaptive ?> <small class="text-muted">распределено</small></td></tr>
                <?php } ?>
                <tr><th>Количество ордеров:</th><td><?= count($result['orders']) ?> / <?= count(array_filter($result['orders'], function($order) { return isset($order['externalId']); })) ?> <small class="text-muted">выставлено</small></td></tr>
                <tr><th>Количество сделок:</th><td><?= $totalCountComplete ?></td></tr>
                <tr><th>Время работы:</th><td><?= $timeWorkH ?> <small class="text-muted"><?= numEnding($timeWorkH, array('час', 'часа', 'часов')) ?>,</small> <?= $timeWorkM ?> <small class="text-muted"><?= numEnding($timeWorkH, array('минута', 'минут', 'минуты')) ?></small></td></tr>
                <?php if (in_array($result['gridOrder']['strategy'], array(5, 6, 7))) { ?>
                <tr><th>Цель по балансу:</th><td><?= $result['gridOrder']['targetNetAsset'] > 0 ? $result['gridOrder']['targetNetAsset'] .' <small class="text-muted">CNY</small>' : '<i>отсутствует</i>' ?></td></tr>
                <tr><th>Эффективность:</th><td><?= rtrim(rtrim(sprintf('%.1f', $profit * 100 / ($totalCountComplete * (($result['gridOrder']['amount'] + $result['gridOrder']['prepayAmount']) * $result['gridOrder']['profit']))), '0'), '.') ?>%</td></tr>
                <?php } ?>
                <tr><th>Суммарный доход:</th><td><?= rtrim(rtrim(sprintf('%.8f', $profit), '0'), '.') ?> <small class="text-muted"><?= in_array($result['gridOrder']['strategy'], array(1, 2, 5, 6, 7)) ? 'CNY' : 'BTC' ?></small></td></tr>
                <tr><th></th><td>
                
                <?= ($earnings < 0 ? $earnings : '+'. $earnings) ?>% <small class="text-muted">всего</small>,
                <?php if ($earningsPerDay !== null) { ?><?= ($earningsPerDay < 0 ? $earningsPerDay : '+'. $earningsPerDay) ?>% <small class="text-muted">сутки</small>,<?php } ?>
                <?php if ($earningsPerHour !== null) { ?><?= ($earningsPerHour < 0 ? $earningsPerHour : '+'. $earningsPerHour) ?>% <small class="text-muted">час</small><?php } ?>
                
                </td></tr>
            </tbody>    
        </table>
    </div>
</div>
<div class="panel panel-default">
    <div class="panel-body">
        <div id="chartdiv" style="width:100%; height:400px;"></div>
    </div>
</div>
<div class="btn-toolbar list-toolbar">
    <div class="btn-group">
        <form method="post">
        <?php if ($result['showButton']['start']) { ?>
            <button class="btn btn-primary" name='start' value='y'><i class="fa fa-play"></i> Старт</button>
        <?php } if ($result['showButton']['stop']) { ?>
            <button class="btn btn-primary" name='stop' value='y'><i class="fa fa-stop"></i> Стоп</button>
        <?php } if ($result['showButton']['remove']) {?>
            <button class="btn btn-primary" name='remove' value='y'><i class="fa fa-trash-o"></i> Удалить</button>
        <?php } ?>
            <input type='hidden' name='clickButtonActive' value='y'>
        </form>
    </div>
<?php if (in_array($result['gridOrder']['strategy'], array(5, 6, 7))) { ?>
    <a class="btn btn-primary" href="./?page=orders-grid-edit&id=<?= $result['gridOrder']['id'] ?>"><i class="fa fa-pencil"></i> Редактировать</a>
<?php } ?>
</div>

<table class="table">
    <thead>
        <tr>
            <th>№</th>
            <th>ID</th>
            <th>Курс покупки / Курс продажи</th>
            <th>Статус</th>
            <th>Внешний ID</th>
            <th>Размер лота</th>
            <th>Кол-во сделок</th>
            <th>Доход</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($result['orders'] as $key => $orderItem) { ?>
    <?php if (in_array($orderItem['id'], $currentOrderItemIds)) { ?>
        <tr class="danger" id="course">
    <?php } elseif ((in_array($result['gridOrder']['strategy'], array(5, 6, 7))) && ($orderItem['id'] >= $result['gridOrder']['adaptiveGridBottom'] && $orderItem['id'] <= $result['gridOrder']['adaptiveGridTop'])) { ?>
        <tr class="warning">
    <?php } else { ?>
        <tr>
    <?php } ?>
            <td><?= $key + 1 ?></td>
            <td class="text-muted"><?= $orderItem['id'] ?></td>
            <td><?= $orderItem['pricePay'] ?> <small class="text-muted">CNY</small> / <?= $orderItem['priceSell'] ?> <small class="text-muted">CNY</small></td>
            <td><i><?= $orderItem['course'] ?></i></td>
            <td><?= $orderItem['externalId'] ?></td>
            <td><?= rtrim(rtrim(sprintf('%.8f', in_array($result['gridOrder']['strategy'], array(5, 6, 7)) ? $orderItem['amount'] + $orderItem['prepay'] : $orderItem['amount']), '0'), '.') ?> <small class="text-muted">BTC</small></td>
            <td><?= $orderItem['count_complete'] ?></td>
            <td><?= rtrim(rtrim(sprintf('%.8f', $orderItem['profit']), '0'), '.') ?> <small class="text-muted"><?= in_array($result['gridOrder']['strategy'], array(1, 2, 5, 6)) ? 'CNY' : 'BTC' ?></small></td>
        </tr>
    <?php } ?>
    </tbody>
</table>
