<?php

$result = array();

$result['arSettings'] = $db->get('setting');
$result['accountsInfo'] = array();

$apiClass = new \traderApi\apiClass;
foreach($result['arSettings'] as $arSettingItem) {
    $apiClass->setApiKey($arSettingItem['apiKey']);
    $apiClass->setSecretKey($arSettingItem['secretKey']);
    $accountInfo = $apiClass->getAccountInfo();
    $result['accountsInfo'][] = array(
        'setting' => $arSettingItem,
        'data' => $accountInfo,
    );
}

?>
<script src="https://www.amcharts.com/lib/3/amcharts.js"></script>
<script src="https://www.amcharts.com/lib/3/serial.js"></script>
<script src="https://www.amcharts.com/lib/3/themes/light.js"></script>
<script>
    AmCharts.ready(function () {
        <?php foreach ($result['accountsInfo'] as $accountInfo) { ?>
        $.getJSON('http://<?= $_SERVER['HTTP_HOST'] ?>/admin/ajax.php?get=statisticForAccount&id=<?= $accountInfo['setting']['id'] ?>&days=2', function (data) {
            var chart;

            chart = new AmCharts.AmSerialChart(AmCharts.themes.light);
            chart.mouseWheelZoomEnabled = true;
            chart.synchronizeGrid = true;
            chart.categoryField = "date";
            
            chart.dataProvider = data;   
            chart.validateData();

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
            valueAxis1.axisThickness = 1;
            valueAxis1.labelsEnabled = false;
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

            chart.write("chartdiv-<?= $accountInfo['setting']['id'] ?>");
        });
        <?php } ?>
    });

    function zoomChart() {
        chart.zoomToIndexes(10, 20);
    }
</script>
<div class="row">
    <?php foreach ($result['accountsInfo'] as $accountInfo) {?>
    <div class="col-sm-6 col-md-6">
        <div class="panel panel-default"> 
            <div class="panel-heading no-collapse">
                <span class="pull-right">
                    <span class="panel-icon pull-right">
                        <a href="./?page=settings-show&id=<?= $accountInfo['setting']['id'] ?>"><i class="fa fa-eye" aria-hidden="true"></i></a>
                    </span>
                </span>
                <?= $accountInfo['setting']['name'] ?>
            </div>
            <div class="panel-body collapse in">
                <p><b>Общая сумма:</b> <?= $accountInfo['data']['total'] ?> CNY (<?= $accountInfo['data']['net_asset'] ?> CNY)</p>
                <table class="table list">
                    <tbody>
                        <tr>
                            <th>&nbsp;</th>
                            <th>BTC</th>
                            <th>CNY</th>
                        </tr>
                        <tr>
                            <th>Доступно</th>
                            <td><?= $accountInfo['data']['available_btc_display'] ?></td>
                            <td><?= $accountInfo['data']['available_cny_display'] ?></td>
                        </tr>
                        <tr>
                            <th>Заморожено</th>
                            <td><?= $accountInfo['data']['frozen_btc_display'] ?></td>
                            <td><?= $accountInfo['data']['frozen_cny_display'] ?></td>
                        </tr>
                        <tr>
                            <th>Всего</th>
                            <td><?= $accountInfo['data']['available_btc_display'] + $accountInfo['data']['frozen_btc_display'] ?></td>
                            <td><?= $accountInfo['data']['available_cny_display'] + $accountInfo['data']['frozen_cny_display'] ?></td>
                        </tr>
                        <tr>
                            <th>Кредит</th>
                            <td><?= $accountInfo['data']['loan_btc_display'] ?></td>
                            <td><?= $accountInfo['data']['loan_cny_display'] ?></td>
                        </tr>
                    </tbody>
                </table>
                <div id="chartdiv-<?= $accountInfo['setting']['id'] ?>" style="width:100%; height:240px;"></div>
            </div>
        </div>
    </div>
    <?php } ?>
</div>
