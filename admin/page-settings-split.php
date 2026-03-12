<?php

$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;

$account = $db->where('id', $id)->getOne('setting');

$apiClass = new \traderApi\apiClass;
$apiClass->setApiKey($account['apiKey']);
$apiClass->setSecretKey($account['secretKey']);

$accountInfo = $apiClass->getAccountInfo();

if ($accountInfo['frozen_btc_display'] == 0 &&
    $accountInfo['frozen_cny_display'] == 0
) {
    $course = botMoney\get('btc');

    $totalAsset    = $accountInfo['total'];
    $totalCnyAsset = $accountInfo['available_cny_display'] + $accountInfo['frozen_cny_display'];
    $totalBtcAsset = $accountInfo['available_btc_display'] + $accountInfo['frozen_btc_display'];
    $totalBtcAssetInCny = $totalBtcAsset * $course['sell'];

    // если в юанях больше, то нам нужно купить за них битки
    if ($totalCnyAsset > $totalBtcAssetInCny) {
        $apiClass->buyOrderMarket($totalCnyAsset - $totalAsset / 2);
    // если в юанях меньше, то нам нужно продать битки
    } elseif ($totalCnyAsset < $totalBtcAssetInCny) {
        $apiClass->sellOrderMarket(($totalBtcAssetInCny - $totalAsset / 2) / $course['sell']);
    }
}

ob_clean();
header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=settings');
exit;