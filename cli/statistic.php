<?php

include __DIR__.'/../autoload.php';

$arConfig = array(
    'pidFile'        => __DIR__ .'/../pid/statistic.pid',
    'logSystemError' => __DIR__ .'/../log/statistic.syserror.log',
    'logOut'         => __DIR__ .'/../log/statistic.out.log',
    'logError'       => __DIR__ .'/../log/statistic.error.log',
);

runDaemon($arConfig);

$oldNetAssets = array();

while (true) {
    $course = botMoney\get('btc');
    $time = time();
    $netAssets = array();

    foreach ($db->get('setting') as $setting) {
        $apiClass = new traderApi\apiClass;
        $apiClass->setApiKey($setting['apiKey']);
        $apiClass->setSecretKey($setting['secretKey']);

        $accountInfo = $apiClass->getAccountInfo();
        $netAssets[$setting['id']] = 0;

        if (isset($accountInfo['net_asset'])) {
            $netAssets[$setting['id']] = $accountInfo['net_asset'];
        }

        $db->insert('apiStatistics', array(
            'time'     => $time,
            'apiId'    => $setting['id'],
            'netAsset' => $netAssets[$setting['id']],
        ));
    }

    // выбираем из БД активные сетки
    foreach ($db->where('active', 1)->get('gridOrders') as $adaptiveGridOrder) {
        if ($adaptiveGridOrder['targetNetAsset'] > 0) {
            if ($netAssets[$adaptiveGridOrder['settingId']] > 0 &&
                $netAssets[$adaptiveGridOrder['settingId']] >= $adaptiveGridOrder['targetNetAsset']
            ) {
                $db->where('id', $adaptiveGridOrder['id']);
                $db->update('gridOrders', array(
                    'timeWork'  => time() - $adaptiveGridOrder['timeStart'],
                    'timeStart' => 0,
                    'active'    => 0,
                ));
                $db->where('gridOrderId', $adaptiveGridOrder['id']);
                $db->update('orderItems', array(
                    'course' => 'remove',
                ));
                $telegramToken = $db->where('param', 'telegramToken')->getValue('config', 'value');
                $telegramProxy = $db->where('param', 'telegramProxy')->getValue('config', 'value');
                // получаем администраторов аккаунта
                $accountUserAdmins = $db->join('users', 'settingUsers.userId = users.id', 'LEFT')
                    ->where('admin', 1)->where('settingId', $adaptiveGridOrder['settingId'])->get('settingUsers');
                $telegramMessage = urlencode("Секта №{$adaptiveGridOrder['id']} остановлена по достижению цели по балансу");
                // отправляем каждому администратору уведомление
                foreach ($accountUserAdmins as $accountUserAdmin) {
                    $apiRequestString = base64_encode("https://api.telegram.org/bot{$telegramToken}/sendMessage?chat_id={$accountUserAdmin['telegramId']}&text={$telegramMessage}");
                    @ file_get_contents("{$telegramProxy}?q={$apiRequestString}"); // ...
                }    
                sendSocketNew(array(
                    'subscriber' => 'base',
                    'data' => array(
                        'command' => 'grid_unactive',
                        'id'      => $adaptiveGridOrder['id'],
                    ),
                    'reply' => false,
                ));
            }
        }
        
        // определяем математическую прибыль
        $profitMath = 0.00000000;
        // выбираем из БД все ордера сетки и суммируем ихнюю прибыль
        foreach ($db->where('gridOrderId', $adaptiveGridOrder['id'])->get('orderItems') as $orderItem) {
            $profitMath += $orderItem['profit'];
        }
        if (array_key_exists($adaptiveGridOrder['settingId'], $oldNetAssets) &&
            array_key_exists($adaptiveGridOrder['settingId'], $netAssets)
        ) {
            $netAsset    = $netAssets[$adaptiveGridOrder['settingId']];
            $oldNetAsset = $oldNetAssets[$adaptiveGridOrder['settingId']];
            $netAssetSag = $netAsset - $oldNetAsset;

            $courseSell = intval($course['sell'] * pow(10, 2)) / pow(10, 2);
            $profitMath = intval($profitMath * pow(10, 2)) / pow(10, 2);

            $db->insert('statistics', array(
                'time'        => $time,
                'gridId'      => $adaptiveGridOrder['id'],
                'course'      => $courseSell,
                'profitMath'  => $profitMath,
                'netAsset'    => $netAsset,
                'netAssetSag' => $netAssetSag,
            ));
        }
    }

    $db->where('netAsset', 0)->delete('apiStatistics');
    $db->where('netAsset', 0)->delete('statistics');

    $oldNetAssets = $netAssets;
    
    sleep(60);
}