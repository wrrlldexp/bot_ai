<?php

function orderAdd($data)
{
    global $db;

    $dbResult = array();
    // выбираем из БД текущий ордер
    $dbResult['orderItem'] = $db->where('id', $data['id'])->getOne('orderItems');
    // выбираем из БД сетку к которой принадлежит ордер
    $dbResult['orderGrid'] = $db->where('id', $dbResult['orderItem']['gridOrderId'])->getOne('gridOrders');

    // если ордер залочен, то ничего не делаем
    if ($dbResult['orderGrid']['strategy'] == 7 && (
        $dbResult['orderItem']['locked'] == 1 || $dbResult['orderItem']['initial'] == 0
    )) {
        return array();
    }
  
    // выбираем из БД настройки сетки для доступа к API
    $dbResult['setting'] = $db->where('id', $dbResult['orderGrid']['settingId'])->getOne('setting');

    // подключаемся к API
    $apiClass = new traderApi\apiClass;
    $apiClass->setApiKey($dbResult['setting']['apiKey']);
    $apiClass->setSecretKey($dbResult['setting']['secretKey']);

    // получаем текущий курс
    $course = botMoney\get('btc');

    // если курс ниже курса продажи, то покупаем 
    if ($dbResult['orderItem']['pricePay'] < $course['sell']) {
        // если адаптивная стратегия
        // если адаптивная + капитализация
        // если адаптивная стратегия без базовых ордеров
        if ($dbResult['orderGrid']['strategy'] == 5 ||
            $dbResult['orderGrid']['strategy'] == 6 ||
            $dbResult['orderGrid']['strategy'] == 7
        ) {
            // отправляем запрос к API на создание ордера на покупку
            $apiResult = $apiClass->buyOrder($dbResult['orderItem']['pricePay'], $dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']);
        // если любая другая
        } else {
            // отправляем запрос к API на создание ордера на покупку
            $apiResult = $apiClass->buyOrder($dbResult['orderItem']['pricePay'], $dbResult['orderItem']['amount']);
        }
        // если ордер успешно создан
        if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
            $db->where('id', $data['id']);
            $db->update('orderItems', array(
                'externalId' => $apiResult['id'],
                'course' => 'buy',
                'initial' => 0,
            ));

            $return = array('result' => 'OK', 'course' => 'buy', 'externalId' => $apiResult['id']);
        } elseif ( ! empty($apiResult['code'])) {
            $return = array('result' => 'FAIL', 'course' => 'buy', 'msg' => $apiResult);
        }
    // если курс выше покупки, то продаём
    } elseif ($dbResult['orderItem']['priceSell'] > $course['buy']) {
        // если адаптивная стратегия
        // если адаптивная + капитализация
        // если адаптивная стратегия без базовых ордеров
        if ($dbResult['orderGrid']['strategy'] == 5 ||
            $dbResult['orderGrid']['strategy'] == 6 ||
            $dbResult['orderGrid']['strategy'] == 7
        ) {
            // отправляем запрос к API на создание ордера на продажу
            $apiResult = $apiClass->sellOrder($dbResult['orderItem']['priceSell'], $dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']);
        // если любая другая
        } else {
            // отправляем запрос к API на создание ордера на продажу
            $apiResult = $apiClass->sellOrder($dbResult['orderItem']['priceSell'], $dbResult['orderItem']['amount']);
        }
        // если ордер успешно создан
        if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
            $db->where('id', $data['id']);
            $db->update('orderItems', array(
                'externalId' => $apiResult['id'],
                'course' => 'sell',
                'initial' => 0,
            ));

            $return = array('result' => 'OK', 'course' => 'sell', 'externalId' => $apiResult['id']);
        } elseif ( ! empty($apiResult['code'])) {
            $return = array('result' => 'FAIL', 'course' => 'sell', 'msg' => $apiResult);
        }
    }

    return $return;
}
