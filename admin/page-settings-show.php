<?php

$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;
$account = $db->where('id', $id)->getOne('setting');

if (empty($account)) {
    exit('Такаой биржевой аккаунт не найден');
}

$apiClass = new \traderApi\apiClass;
$apiClass->setApiKey($account['apiKey']);
$apiClass->setSecretKey($account['secretKey']);
$accountInfo = $apiClass->getAccountInfo();

$accountUserIds = array();
foreach ($db->where('settingId', $account['id'])->get('settingUsers') as $accountUser) {
    $accountUserIds[] = $accountUser['userId'];
    $accountUsers[$accountUser['userId']] = $accountUser;
}
$users = array();
if (count($accountUserIds)) {
    foreach ($db->where('id', $accountUserIds, 'in')->get('users') as $user) {
        $users[] = $user + $accountUsers[$user['id']];
    }
}
    
?>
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

        $.getJSON('http://<?= $_SERVER['HTTP_HOST'] ?>/admin/ajax.php?get=statisticForAccount&id=<?= $account['id'] ?>', function (data) {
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
        valueAxis1.axisColor = "#67B7DC";
        valueAxis1.gridAlpha = 0;
        valueAxis1.axisThickness = 2;
        chart.addValueAxis(valueAxis1);

        var graph1 = new AmCharts.AmGraph();
        graph1.valueAxis = valueAxis1;
        graph1.valueField = "netAsset";
        graph1.title = "Баланс";
        graph1.bullet = "round";
        graph1.hideBulletsCount = 30;
        graph1.bulletBorderThickness = 1;
        chart.addGraph(graph1);

        var chartCursor = new AmCharts.ChartCursor();
        chartCursor.cursorAlpha = 0.1;
        chartCursor.fullWidth = true;
        chartCursor.categoryBalloonDateFormat = "MMM DD HH:NN, YYYY";
        chartCursor.cursorColor = "#428BCA";
        chartCursor.valueLineBalloonEnabled = false;
        chart.addChartCursor(chartCursor);

        var chartScrollbar = new AmCharts.ChartScrollbar();
        chartScrollbar.scrollbarHeight = 5;
        chartScrollbar.offset = 0;
        chart.addChartScrollbar(chartScrollbar);

        chart.write("chartdiv");
    });

    function zoomChart() {
        chart.zoomToIndexes(10, 20);
    }
</script>
<div class="panel panel-default">
    <a href="" class="panel-heading">Биржевой аккаунт "<?= $account['name'] ?>"</a>
    <div class="panel-body">
        <table class="table">
            <tbody>
                <tr><th width="300px" style="border:0px;">Номер:</th><td style="border:0px;"><?= $account['id'] ?></td></tr>
                <tr><th>Общая сумма:</th><td><?= $accountInfo['total'] ?> <small class="text-muted">CNY</small> / <?= $accountInfo['net_asset'] ?> <small class="text-muted">CNY</small></td></tr>
                <tr><th>Ключ API:</th><td><?= $account['apiKey'] ?></td></tr>
                <tr><th>Секретный ключ:</th><td><?= $account['secretKey'] ?></td></tr>
            </tbody>
        </table>
        <table class="table">
            <tbody>
                <tr><th width="300px" style="border:0px;">&nbsp;</th><th style="border:0px;">BTC</th><th style="border:0px;">CNY</th></tr>
                <tr><th>Доступно:</th><td><?= $accountInfo['available_btc_display'] ?></td><td><?= $accountInfo['available_cny_display'] ?></td></tr>
                <tr><th>Заморожено:</th><td><?= $accountInfo['frozen_btc_display'] ?></td><td><?= $accountInfo['frozen_cny_display'] ?></td></tr>
                <tr><th>Всего:</th><td><?= $accountInfo['available_btc_display'] + $accountInfo['frozen_btc_display'] ?></td><td><?= $accountInfo['available_cny_display'] + $accountInfo['frozen_cny_display'] ?></td></tr>
                <tr><th>Кредит:</th><td><?= $accountInfo['loan_btc_display'] ?></td><td><?= $accountInfo['loan_cny_display'] ?></td></tr>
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
        <a class="btn btn-primary" href="./?page=settings-edit&id=<?= $account['id'] ?>"><i class="fa fa-pencil"></i> Редактировать</a>
        <a class="btn btn-primary" href="./?page=settings-delete&id=<?= $account['id'] ?>" onclick="return confirm('Вы уверены что хотите удалить?')"><i class="fa fa-trash-o"></i> Удалить</a>
    </div>
    <a class="btn btn-primary" href="./?page=settings-split&id=<?= $account['id'] ?>"><i class="fa fa-money"></i> Разделить баланс</a>
    <a class="btn btn-primary" href="./?page=settings-user-add&id=<?= $account['id'] ?>"><i class="fa fa-plus"></i> Добавить пользователя</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>#</th>
            <th>Имя пользователя Telegram</th>
            <th>Доля капитала</th>
            <th>Админ</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $user) { ?>
        <tr>
            <td><?= $user['id'] ?></td>
            <td>@<?= $user['telegram'] ?></td>
            <td><?= $user['percent'] ?>%</td>
            <td><?= $user['admin'] == 1 ? 'да' : 'нет' ?></td>
            <td>
                <div class="btn-group btn-group-xs pull-right">
                    <a class="btn btn-default" href="./?page=settings-user-edit&accountId=<?= $id ?>&id=<?= $user['id'] ?>"><i class="fa fa-pencil"></i></a>
                    <a class="btn btn-default" href="./?page=settings-user-delete&accountId=<?= $id ?>&id=<?= $user['id'] ?>" onclick="return confirm('Вы уверены что хотите удалить?')"><i class="fa fa-trash-o text-danger"></i></a>
                </div>
            </td>
        </tr>
    <?php } ?>
    </tbody>
</table>