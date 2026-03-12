<?php

function orderRemove($data)
{
    global $db;

    $dbResult = array();
    // выбираем из БД текущий ордер
    $dbResult['orderItem'] = $db->where('id', $data['id'])->getOne('orderItems');
    // выбираем из БД сетку к которой принадлежит ордер
    $dbResult['orderGrid'] = $db->where('id', $dbResult['orderItem']['gridOrderId'])->getOne('gridOrders');
    // выбираем из БД настройки сетки для доступа к API
    $dbResult['setting']   = $db->where('id', $dbResult['orderGrid']['settingId'])->getOne('setting');

    // подключаемся к API
    $apiClass = new traderApi\apiClass;
    $apiClass->setApiKey($dbResult['setting']['apiKey']);
    $apiClass->setSecretKey($dbResult['setting']['secretKey']);

    $apiResult['result'] = 'success';
    // если у ордера есть внешний ключ
    if ( ! empty($dbResult['orderItem']['externalId'])) {
        // отправляем запрос к API на отмену ордера
        $apiResult = $apiClass->cancelOrder($dbResult['orderItem']['externalId']);
    }
    // если ордер успешно отменён (сейчас или раннее)
    if (( ! empty($apiResult['result']) && $apiResult['result'] == 'success') ||
        (isset($apiResult['code']) && ($apiResult['code'] == 41 || $apiResult['code'] == 42))
    ) {
        $db->where('id', $data['id']);
        $db->update('orderItems', array(
            'externalId' => null,
            'course' => 'unactive',
        ));

        $return = array('result' => 'OK');
    } else {
        $return = array('result' => 'FAIL', 'msg' => $apiResult);
    }

    return $return;
}
