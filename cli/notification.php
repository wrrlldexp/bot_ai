<?php

include __DIR__.'/../autoload.php';

date_default_timezone_set('Europe/Moscow');

$arConfig = array(
    'pidFile'        => __DIR__ .'/../pid/notification.pid',
    'logSystemError' => __DIR__ .'/../log/notification.syserror.log',
    'logOut'         => __DIR__ .'/../log/notification.out.log',
    'logError'       => __DIR__ .'/../log/notification.error.log',
);

runDaemon($arConfig);

while (true) {
    $telegramToken = $db->where('param', 'telegramToken')->getValue('config', 'value');
    $telegramProxy = $db->where('param', 'telegramProxy')->getValue('config', 'value');
    $telegramHour  = $db->where('param', 'telegramHour')->getValue('config', 'value');
    
    if ($telegramToken && $telegramProxy && $telegramHour) {
        $apiRequestString = base64_encode("https://api.telegram.org/bot{$telegramToken}/getUpdates");
        if ($apiResult = file_get_contents("{$telegramProxy}?q={$apiRequestString}")) {
            $apiResult = json_decode($apiResult, true);
            if (isset($apiResult['ok']) && $apiResult['ok']) {
                $users = array();
                foreach ($db->get('users') as $user) {
                    $users[$user['telegram']] = $user;
                }
                $chats = array();
                foreach ($apiResult['result'] as $update) {
                    $chats[$update['message']['from']['username']] = $update['message']['from']['id'];
                }
                foreach ($chats as $chatUsername => $chatId) {
                    if (isset($users[$chatUsername])) {
                        if ($users[$chatUsername]['telegramId'] == 0 ||
                            $users[$chatUsername]['telegramId'] != $chatId
                        ) {
                            $db->where('id', $users[$chatUsername]['id']);
                            $db->update('users', array('telegramId' => $chatId));
                        }
                    }
                }
            }
        }
        if ($telegramHour == date("H")) {
            $dayOfWeek = date("w");
            $dayOfWeek = $dayOfWeek == 0 ? 7 : $dayOfWeek;
            foreach ($db->get('users') as $user) {
                if (in_array($dayOfWeek, json_decode($user['reports'], true))) {
                    if ($user['dayOfWeek'] != $dayOfWeek) {
                        $telegramMessage = "";
                        $userAccounts = $db->join('setting', 'settingUsers.settingId = setting.id', 'LEFT')
                            ->where('userId', $user['id'])->get('settingUsers');
                        $userAccountPrevNetAssets = json_decode($user['netAssets'], true);
                        $userAccountNetAssets = array();
                        foreach ($userAccounts as $userAccount) {
                            $apiClass = new \traderApi\apiClass;
                            $apiClass->setApiKey($userAccount['apiKey']);
                            $apiClass->setSecretKey($userAccount['secretKey']);
                            $accountInfo = $apiClass->getAccountInfo();
                            if ($userAccount['percent'] == 100) {
                                $userAccountNetAsset = $accountInfo['net_asset'];
                            } else {
                                $userAccountNetAsset = $accountInfo['net_asset'] / 100 * $userAccount['percent'];
                                $userAccountNetAsset = intval($userAccountNetAsset * pow(10, 2)) / pow(10, 2);
                            }
                            $userAccountEarnings = '+100';
                            $userAccountNetAssets[$userAccount['settingId']] = $userAccountNetAsset;
                            if (isset($userAccountPrevNetAssets[$userAccount['settingId']]) &&
                                $userAccountPrevNetAssets[$userAccount['settingId']] != 0
                            ) {
                                $userAccountEarnings = $userAccountNetAsset / ($userAccountPrevNetAssets[$userAccount['settingId']] / 100) - 100;
                                $userAccountEarnings = intval($userAccountEarnings * pow(10, 2)) / pow(10, 2);
                                $userAccountEarnings = $userAccountEarnings < 0 ? $userAccountEarnings : "+{$userAccountEarnings}";
                            }
                            $telegramMessage .= "Аккаунт '{$userAccount['name']}' {$userAccountNetAsset} CNY ({$userAccountEarnings}%)\r\n";
                        }
                        $apiRequestString = base64_encode("https://api.telegram.org/bot{$telegramToken}/sendMessage?chat_id={$user['telegramId']}&text=". urlencode($telegramMessage));
                        if ($apiResult = file_get_contents("{$telegramProxy}?q={$apiRequestString}")) {
                            $apiResult = json_decode($apiResult, true);
                            if (isset($apiResult['ok']) && $apiResult['ok']) {
                                $db->where('id', $user['id']);
                                $db->update('users', array(
                                    'dayOfWeek' => $dayOfWeek,
                                    'netAssets' => json_encode($userAccountNetAssets)
                                ));
                            }
                        }
                        // echo $dayOfWeek . ' | '. $user['telegram'] . ' | ' . $telegramMessage . PHP_EOL;
                    }
                }
            }
        }
    }
    
    // https://api.telegram.org/bot258451319:AAEa2vparSHANHDYmrcqnXyTVgtf8oqX9NA/sendMessage?chat_id=26155401&text=OLOLO

    sleep(60 * 15);
}