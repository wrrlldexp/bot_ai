<?php

function orderCheck($data)
{
    global $db;

    $dbResult = array();
    // выбираем из БД текущий ордер
    $dbResult['orderItem'] = $db->where('id', $data['id'])->getOne('orderItems');
    // выбираем из БД сетку к которой принадлежит ордер
    $dbResult['orderGrid'] = $db->where('id', $dbResult['orderItem']['gridOrderId'])->getOne('gridOrders');

    // если ордер залочен, то ничего не делаем
    if ($dbResult['orderGrid']['strategy'] == 7 &&
        $dbResult['orderItem']['locked'] == 1
    ) {
        return array();
    }

    // выбираем из БД настройки сетки для доступа к API
    $dbResult['setting'] = $db->where('id', $dbResult['orderGrid']['settingId'])->getOne('setting');

    // подключаемся к API
    $apiClass = new traderApi\apiClass;
    $apiClass->setApiKey($dbResult['setting']['apiKey']);
    $apiClass->setSecretKey($dbResult['setting']['secretKey']);

    // запрашиваем данные по ордеру от API
    $remoteOrder = $apiClass->getOrderId($dbResult['orderItem']['externalId']);

    // если ордер полностью исполнился
    if ( ! empty($remoteOrder['status']) && $remoteOrder['status'] == 2) {
        // если стратегия адаптивная
        if ($dbResult['orderGrid']['strategy'] == 5 ||
            $dbResult['orderGrid']['strategy'] == 6 ||
            $dbResult['orderGrid']['strategy'] == 7
        ) {
            // ещё раз выбираем из БД текущий ордер что бы у нас были самые актуальные данные 
            $dbResult['orderItem'] = $db->where('id', $data['id'])->getOne('orderItems');
        }
        // логирование сделки
        $logFile = __DIR__ .'/../log/transactions.'. $dbResult['orderGrid']['id'] .'.log';
        if ($dbResult['orderItem']['course'] == 'buy') {
            file_put_contents($logFile, $data['id'] .': купил  '. $remoteOrder['order_amount'] .' по '. $remoteOrder['order_price'] . PHP_EOL, FILE_APPEND);
        } elseif ($dbResult['orderItem']['course'] == 'sell') {
            file_put_contents($logFile, $data['id'] .': продал '. $remoteOrder['order_amount'] .' за '. $remoteOrder['order_price'] . PHP_EOL, FILE_APPEND);
        }

        // если ордер был на покупку, то перевыставляем его на продажу
        if ($dbResult['orderItem']['course'] == 'buy') {
            // если простая стратегия
            // если стратегия капитализация
            // если стратегия реверс
            if ($dbResult['orderGrid']['strategy'] == 1 ||
                $dbResult['orderGrid']['strategy'] == 2 ||
                $dbResult['orderGrid']['strategy'] == 3
            ) {
                // отправляем запрос к API на создание ордера на продажу
                $apiResult = $apiClass->sellOrder($dbResult['orderItem']['priceSell'], $dbResult['orderItem']['amount']);
                // если ордер успешно создан
                if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                    $db->where('id', $data['id']);
                    $db->update('orderItems', array(
                        'externalId' => $apiResult['id'],
                        'course' => 'sell',
                        'time'   => time(),
                    ));
                    $return = array('result' => 'OK', 'course' => 'sell', 'externalId' => $apiResult['id']);
                } else {
                    $return = array('result' => 'FAIL', 'course' => 'sell', 'msg' => $apiResult);
                }

            // если стратегия реверс + капитализация
            } elseif ($dbResult['orderGrid']['strategy'] == 4) {
                // отправляем запрос к API на создание ордера на продажу
                $apiResult = $apiClass->sellOrder($dbResult['orderItem']['priceSell'], $dbResult['orderGrid']['amount']);
                // если ордер успешно создан
                if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                    $db->where('id', $data['id']);
                    $db->update('orderItems', array(
                        'externalId' => $apiResult['id'],
                        'course' => 'sell',
                        'time'   => time(),
                    ));
                    $return = array('result' => 'OK', 'course' => 'sell', 'externalId' => $apiResult['id']);
                } else {
                    $return = array('result' => 'FAIL', 'course' => 'sell', 'msg' => $apiResult);
                }

            // если адаптивная стратегия
            // если адаптивная + капитализация
            // если адаптивная стратегия без базовых ордеров
            } elseif (
                $dbResult['orderGrid']['strategy'] == 5 ||
                $dbResult['orderGrid']['strategy'] == 6 ||
                $dbResult['orderGrid']['strategy'] == 7
            ) {
                // если установлен флаг что нужно совершить перекупку
                if ($dbResult['orderItem']['reBuy'] == 1) {
                    // отправляем запрос к API на создание ордера на перекупку
                    $apiResult = $apiClass->buyOrder($dbResult['orderItem']['pricePay'], $dbResult['orderItem']['prepay']);
                    // если ордер успешно создан
                    if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                        $db->where('id', $data['id']);
                        $db->update('orderItems', array(
                            'externalId' => $apiResult['id'],
                            'reBuy'  => 0,
                            'course' => 'buy',
                            'time'   => time(),
                        ));

                        $return = array('result' => 'OK', 'course' => '(re)buy', 'externalId' => $apiResult['id']);
                    } else {
                        file_put_contents($logFile, $data['id'] .': ОШИБКА '. (isset($apiResult['code']) ? $apiResult['code'] : json_encode($apiResult)) .', не могу купить: '. $dbResult['orderItem']['prepay'] . PHP_EOL, FILE_APPEND);
                        $return = array('result' => 'FAIL', 'course' => '(re)buy', 'msg' => $apiResult);
                        // если адаптивная + капитализация
                        if ($dbResult['orderGrid']['strategy'] == 6 && $dbResult['orderGrid']['cantBuy'] == 0) {
                            $db->where('id', $dbResult['orderGrid']['id']);
                            $db->update('gridOrders', array('cantBuy' => $dbResult['orderItem']['prepay']));
                        }
                    }
                } else {
                    if ($dbResult['orderItem']['reSell'] == 1) {
                        $db->where('id', $data['id']);
                        $db->update('orderItems', array(
                            'reSell' => 0,
                        ));
                    }
                    // отправляем запрос к API на создание ордера на продажу
                    $apiResult = $apiClass->sellOrder($dbResult['orderItem']['priceSell'], $dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']);
                    // если ордер успешно создан
                    if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                        $db->where('id', $data['id']);
                        $db->update('orderItems', array(
                            'externalId' => $apiResult['id'],
                            'course' => 'sell',
                            'time'   => time(),
                        ));

                        $return = array('result' => 'OK', 'course' => 'sell', 'externalId' => $apiResult['id']);
                    } else {
                        file_put_contents($logFile, $data['id'] .': ОШИБКА '. (isset($apiResult['code']) ? $apiResult['code'] : json_encode($apiResult)) .', не могу продать: '. ($dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']) . PHP_EOL, FILE_APPEND);
                        $return = array('result' => 'FAIL', 'course' => 'sell', 'msg' => $apiResult);
                        // если адаптивная + капитализация
                        if ($dbResult['orderGrid']['strategy'] == 6 && $dbResult['orderGrid']['cantSell'] == 0) {
                            $db->where('id', $dbResult['orderGrid']['id']);
                            $db->update('gridOrders', array('cantSell' => $dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']));
                        }
                    }
                }
            }
        // если ордер был на продажу, то перевыставляем его на покупку
        } elseif ($dbResult['orderItem']['course'] == 'sell') {

            // если простая стратегия
            if ($dbResult['orderGrid']['strategy'] == 1) {
                // расчитываем прибыль от продажи
                $currentProfit = $remoteOrder['order_amount'] * $dbResult['orderGrid']['profit'];
                $currentProfit = intval($currentProfit * pow(10, 8)) / pow(10, 8);

                // отправляем запрос к API на создание ордера на покупку
                $apiResult = $apiClass->buyOrder($dbResult['orderItem']['pricePay'], $dbResult['orderItem']['amount']);
                // если ордер успешно создан
                if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                    $db->where('id', $data['id']);
                    $db->update('orderItems', array(
                        'externalId' => $apiResult['id'],
                        'profit' => $dbResult['orderItem']['profit'] + $currentProfit,
                        'course' => 'buy',
                        'count_complete' => $db->inc(1),
                        'time'   => time(),
                    ));

                    $return = array('result' => 'OK', 'course' => 'buy', 'externalId' => $apiResult['id']);
                } else {
                    $return = array('result' => 'FAIL', 'course' => 'buy', 'msg' => $apiResult);
                }

            // если стратегия капитализация
            } elseif ($dbResult['orderGrid']['strategy'] == 2) {
                // расчитываем прибыль от продажи
                $currentProfit = $remoteOrder['order_amount'] * $dbResult['orderGrid']['profit'];
                $currentProfit = intval($currentProfit * pow(10, 8)) / pow(10, 8);
                // расчитываем лот ордера с учётом прибыли от продажи
                $dbResult['orderItem']['amount'] = $dbResult['orderItem']['amount'] + ($currentProfit / $dbResult['orderItem']['pricePay']);
                $dbResult['orderItem']['amount'] = intval($dbResult['orderItem']['amount'] * pow(10, 8)) / pow(10, 8);

                // отправляем запрос к API на создание ордера на покупку
                $apiResult = $apiClass->buyOrder($dbResult['orderItem']['pricePay'], $dbResult['orderItem']['amount']);
                // если ордер успешно создан
                if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                    $db->where('id', $data['id']);
                    $db->update('orderItems', array(
                        'externalId' => $apiResult['id'],
                        'amount' => $dbResult['orderItem']['amount'],
                        'profit' => $dbResult['orderItem']['profit'] + $currentProfit,
                        'course' => 'buy',
                        'count_complete' => $db->inc(1),
                        'time'   => time(),
                    ));

                    $return = array('result' => 'OK', 'course' => 'buy', 'externalId' => $apiResult['id']);
                } else {
                    $return = array('result' => 'FAIL', 'course' => 'buy', 'msg' => $apiResult);
                }

            // если стратегия реверс
            } elseif ($dbResult['orderGrid']['strategy'] == 3) {
                // расчитываем прибыль от продажи
				$currentProfit = $remoteOrder['order_amount'] * $dbResult['orderGrid']['profit'] / $dbResult['orderItem']['pricePay'];
                $currentProfit = intval($currentProfit * pow(10, 8)) / pow(10, 8);
                // расчитываем лот ордера с учётом прибыли от продажи
                $dbResult['orderItem']['amount'] = $dbResult['orderItem']['amount'] + $currentProfit;

                // отправляем запрос к API на создание ордера на покупку
                $apiResult = $apiClass->buyOrder($dbResult['orderItem']['pricePay'], $dbResult['orderItem']['amount']);
                // если ордер успешно создан
                if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                    $db->where('id', $data['id']);
                    $db->update('orderItems', array(
                        'externalId' => $apiResult['id'],
                        'profit' => $dbResult['orderItem']['profit'] + $currentProfit,
                        'course' => 'buy',
                        'count_complete' => $db->inc(1),
                        'time'   => time(),
                    ));

                    $return = array('result' => 'OK', 'course' => 'buy', 'externalId' => $apiResult['id']);
                } else {
                    $return = array('result' => 'FAIL', 'course' => 'buy', 'msg' => $apiResult);
                }

            // если стратегия реверс + капитализация
            } elseif ($dbResult['orderGrid']['strategy'] == 4) {
                // расчитываем прибыль от продажи
				$currentProfit = $remoteOrder['order_amount'] * $dbResult['orderGrid']['profit'] / $dbResult['orderItem']['pricePay'];
                $currentProfit = intval($currentProfit * pow(10, 8)) / pow(10, 8);
                // расчитываем лот ордера с учётом прибыли от продажи
                $dbResult['orderItem']['amount'] = $dbResult['orderItem']['amount'] + $currentProfit;
                $dbResult['orderItem']['amount'] = intval($dbResult['orderItem']['amount'] * pow(10, 8)) / pow(10, 8);

                // отправляем запрос к API на создание ордера на покупку
                $apiResult = $apiClass->buyOrder($dbResult['orderItem']['pricePay'], $dbResult['orderItem']['amount']);
                // если ордер успешно создан
                if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                    $db->where('id', $data['id']);
                    $db->update('orderItems', array(
                        'externalId' => $apiResult['id'],
                        'amount' => $dbResult['orderItem']['amount'],
                        'profit' => $dbResult['orderItem']['profit'] + $currentProfit,
                        'course' => 'buy',
                        'count_complete' => $db->inc(1),
                        'time'   => time(),
                    ));

                    $return = array('result' => 'OK', 'course' => 'buy', 'externalId' => $apiResult['id']);
                } else {
                    $return = array('result' => 'FAIL', 'course' => 'buy', 'msg' => $apiResult);
                }

            // если адаптивная стратегия
            // если адаптивная стратегия без базовых ордеров
            } elseif (
                $dbResult['orderGrid']['strategy'] == 5 ||
                $dbResult['orderGrid']['strategy'] == 7
            ) {
                // расчитываем прибыль от продажи
                $currentProfit = $remoteOrder['order_amount'] * $dbResult['orderGrid']['profit'];
                $currentProfit = intval($currentProfit * pow(10, 8)) / pow(10, 8);
                // если установлен флаг что нужно совершить перепродажу
                if ($dbResult['orderItem']['reSell'] == 1) {
                    // отправляем запрос к API на создание ордера на перепродажу
                    $apiResult = $apiClass->sellOrder($dbResult['orderItem']['priceSell'], $dbResult['orderItem']['prepay']);
                    // если ордер успешно создан
                    if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                        $db->where('id', $data['id']);
                        $db->update('orderItems', array(
                            'externalId' => $apiResult['id'],
                            'profit' => $dbResult['orderItem']['profit'] + $currentProfit,
                            'reSell' => 0,
                            'course' => 'sell',
                            'time'   => time(),
                        ));

                        $return = array('result' => 'OK', 'course' => '(re)sell', 'externalId' => $apiResult['id']);
                    } else {
                        file_put_contents($logFile, $data['id'] .': ОШИБКА '. (isset($apiResult['code']) ? $apiResult['code'] : json_encode($apiResult)) .', не могу продать: '. $dbResult['orderItem']['prepay'] . PHP_EOL, FILE_APPEND);
                        $return = array('result' => 'FAIL', 'course' => '(re)sell', 'msg' => $apiResult);
                    }
                } else {
                    if ($dbResult['orderItem']['reBuy'] == 1) {
                        $db->where('id', $data['id']);
                        $db->update('orderItems', array(
                            'reBuy' => 0,
                        ));
                    }
                    // отправляем запрос к API на создание ордера на покупку
                    $apiResult = $apiClass->buyOrder($dbResult['orderItem']['pricePay'], $dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']);
                    // если ордер успешно создан
                    if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                        $db->where('id', $data['id']);
                        $db->update('orderItems', array(
                            'externalId' => $apiResult['id'],
                            'profit' => $dbResult['orderItem']['profit'] + $currentProfit,
                            'course' => 'buy',
                            'count_complete' => $db->inc(1),
                            'time'   => time(),
                        ));

                        $return = array('result' => 'OK', 'course' => 'sell', 'externalId' => $apiResult['id']);
                    } else {
                        file_put_contents($logFile, $data['id'] .': ОШИБКА '. (isset($apiResult['code']) ? $apiResult['code'] : json_encode($apiResult)) .', не могу купить: '. ($dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']) . PHP_EOL, FILE_APPEND);
                        $return = array('result' => 'FAIL', 'course' => 'sell', 'msg' => $apiResult);
                    }
                }

            // если адаптивная + капитализация
            } elseif ($dbResult['orderGrid']['strategy'] == 6) {
                // расчитываем прибыль от продажи
                $currentProfit = $remoteOrder['order_amount'] * $dbResult['orderGrid']['profit'];
                $currentProfit = intval($currentProfit * pow(10, 8)) / pow(10, 8);
                // расчитываем лот ордера с учётом прибыли от продажи
                $dbResult['orderItem']['amount'] = $dbResult['orderItem']['amount'] + ($currentProfit / $dbResult['orderItem']['pricePay']);
                $dbResult['orderItem']['amount'] = intval($dbResult['orderItem']['amount'] * pow(10, 8)) / pow(10, 8);

                // если установлен флаг что нужно совершить перепродажу
                if ($dbResult['orderItem']['reSell'] == 1) {
                    // отправляем запрос к API на создание ордера на перепродажу
                    $apiResult = $apiClass->sellOrder($dbResult['orderItem']['priceSell'], $dbResult['orderItem']['prepay']);
                    // если ордер успешно создан
                    if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                        $db->where('id', $data['id']);
                        $db->update('orderItems', array(
                            'externalId' => $apiResult['id'],
                            'profit' => $dbResult['orderItem']['profit'] + $currentProfit,
                            'reSell' => 0,
                            'course' => 'sell',
                            'time'   => time(),
                        ));

                        $return = array('result' => 'OK', 'course' => '(re)sell', 'externalId' => $apiResult['id']);
                    } else {
                        file_put_contents($logFile, $data['id'] .': ОШИБКА '. (isset($apiResult['code']) ? $apiResult['code'] : json_encode($apiResult)) .', не могу продать: '. $dbResult['orderItem']['prepay'] . PHP_EOL, FILE_APPEND);
                        $return = array('result' => 'FAIL', 'course' => '(re)sell', 'msg' => $apiResult);
                        // если адаптивная + капитализация
                        if ($dbResult['orderGrid']['strategy'] == 6 && $dbResult['orderGrid']['cantSell'] == 0) {
                            $db->where('id', $dbResult['orderGrid']['id']);
                            $db->update('gridOrders', array('cantSell' => $dbResult['orderItem']['prepay']));
                        }
                    }
                } else {
                    if ($dbResult['orderItem']['reBuy'] == 1) {
                        $db->where('id', $data['id']);
                        $db->update('orderItems', array(
                            'reBuy' => 0,
                        ));
                    }
                    // отправляем запрос к API на создание ордера на покупку
                    $apiResult = $apiClass->buyOrder($dbResult['orderItem']['pricePay'], $dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']);
                    // если ордер успешно создан
                    if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                        $db->where('id', $data['id']);
                        $db->update('orderItems', array(
                            'externalId' => $apiResult['id'],
                            'amount' => $dbResult['orderItem']['amount'],
                            'profit' => $dbResult['orderItem']['profit'] + $currentProfit,
                            'course' => 'buy',
                            'count_complete' => $db->inc(1),
                            'time'   => time(),
                        ));

                        $return = array('result' => 'OK', 'course' => 'sell', 'externalId' => $apiResult['id']);
                    } else {
                        file_put_contents($logFile, $data['id'] .': ОШИБКА '. (isset($apiResult['code']) ? $apiResult['code'] : json_encode($apiResult)) .', не могу купить: '. ($dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']) . PHP_EOL, FILE_APPEND);
                        $return = array('result' => 'FAIL', 'course' => 'sell', 'msg' => $apiResult);
                        // если адаптивная + капитализация
                        if ($dbResult['orderGrid']['strategy'] == 6 && $dbResult['orderGrid']['cantBuy'] == 0) {
                            $db->where('id', $dbResult['orderGrid']['id']);
                            $db->update('gridOrders', array('cantBuy' => $dbResult['orderItem']['amount'] + $dbResult['orderItem']['prepay']));
                        }
                    }
                }
            }
        }
    } elseif ( ! empty($remoteOrder['code'])) {
        $return = array('result' => 'fail', 'msg' => $remoteOrder);
    } else {
        $return = array();
    }

    return $return;
}
