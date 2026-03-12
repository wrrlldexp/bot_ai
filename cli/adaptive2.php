<?php

include __DIR__ .'/../autoload.php';

$arConfig = array(
    'pidFile'        => __DIR__ .'/../pid/adaptive2.pid',
    'logSystemError' => __DIR__ .'/../log/adaptive2.syserror.log',
    'logOut'         => __DIR__ .'/../log/adaptive2.out.log',
    'logError'       => __DIR__ .'/../log/adaptive2.error.log',
);

runDaemon($arConfig);

while (true) {
    // выбираем из БД активные адаптивные сетки
    $adaptiveGridOrders = $db->where('strategy', 7)->where('active', 1)->get('gridOrders');
    foreach ($adaptiveGridOrders as $adaptiveGridOrder) {
        if ($adaptiveGridOrder['adaptiveTimer'] < time()) {
            // сторим подсетку в первый раз
            if ($adaptiveGridOrder['adaptiveGridTop']    == 0 ||
                $adaptiveGridOrder['adaptiveGridBottom'] == 0
            ) {
                echo 'Building the grid.'. PHP_EOL;
                // получаем текущий курс биржи
                $course = botMoney\get('btc');
                // получаем все ордера принадлежащие сетке
                $orderItems = $db->where('gridOrderId', $adaptiveGridOrder['id'])->orderBy('id', 'desc')->get('orderItems');
                $sellOrderItems = array();
                $buyOrderItems  = array();
                // формируем два массива содержащие ордера на продажу и покупку
                foreach ($orderItems as $orderItem) {
                    if ($orderItem['pricePay'] < $course['sell']) {
                        $buyOrderItems[]  = $orderItem;
                    } elseif ($orderItem['priceSell'] > $course['buy']) {
                        $sellOrderItems[] = $orderItem;
                    }
                }
                // распределяем аванс по ордерам на продажу
                $prepayBtcTail = $adaptiveGridOrder['prepayBtc'];
                foreach (array_reverse($sellOrderItems) as $sellOrderItem) {
                    if ((string)$prepayBtcTail >= $adaptiveGridOrder['amount']) {
                        $prepayBtcTail -= $adaptiveGridOrder['amount'];
                        // сохраняем ID ордера как верхнюю границы подсетки
                        $adaptiveGridTop = $sellOrderItem['id'];
                        $db->where('id', $sellOrderItem['id']);
                        $db->update('orderItems', array('locked' => 0, 'initial' => 1));
                    } else {
                        break;
                    }
                }
                // распределяем аванс по ордерам на покупку
                $prepayCnyTail = $adaptiveGridOrder['prepayCny'];
                foreach ($buyOrderItems as $buyOrderItem) {
                    // конвертируем аванс BTC в CNY по курсу покупки текущего ордера
                    $prepayAmountCny = $adaptiveGridOrder['amount'] * $buyOrderItem['pricePay'];
                    if ($prepayCnyTail >= $prepayAmountCny) {
                        $prepayCnyTail -= $prepayAmountCny;
                        // сохраняем ID ордера как нижнюю границы подсетки
                        $adaptiveGridBottom = $buyOrderItem['id'];
                        $db->where('id', $buyOrderItem['id']);
                        $db->update('orderItems', array('locked' => 0, 'initial' => 1));
                    } else {
                        break;
                    }
                }
                // обновляем подсетку в БД
                $db->where('id', $adaptiveGridOrder['id']);
                $db->update('gridOrders', array(
                    'adaptiveTimer'      => time() + 15,
                    'adaptiveGridTop'    => $adaptiveGridTop,
                    'adaptiveGridBottom' => $adaptiveGridBottom,
                ));
                sleep(5);
            // сдвигаем подсетку
            } else {
                // получаем все ордера принадлежащие сетке
                $orderItems = $db->where('gridOrderId', $adaptiveGridOrder['id'])->orderBy('id', 'desc')->get('orderItems');
                // получаем верхнюю и нижнюю границы подсетки
                $adaptiveGridTop    = $adaptiveGridOrder['adaptiveGridTop'];
                $adaptiveGridBottom = $adaptiveGridOrder['adaptiveGridBottom'];
                // получаем настройки сетки
                $setting = $db->where('id', $adaptiveGridOrder['settingId'])->getOne('setting');
                // подключаемся к API
                $apiClass = new traderApi\apiClass;
                $apiClass->setApiKey($setting['apiKey']);
                $apiClass->setSecretKey($setting['secretKey']);
                // получаем текущий курс биржи
                $course = botMoney\get('btc');
                $avgCourse = ($course['buy'] + $course['sell']) / 2;
                // выбираем ордер соответствующий текущему курсу
                $currentOrderItem = null;
                // если сетка асимметричная
                if ($adaptiveGridOrder['step'] != $adaptiveGridOrder['profit']) {
                    $currentOrderItems = array();
                    foreach ($orderItems as $orderItem) {
                        if ($orderItem['pricePay']  < $avgCourse &&
                            $orderItem['priceSell'] > $avgCourse
                        ) {
                            $currentOrderItems[] = $orderItem;
                        }
                    }
                    if (count($currentOrderItems)) {
                        $currentOrderItemTop    = reset($currentOrderItems);
                        $currentOrderItemBottom = end($currentOrderItems);
                        // если курс ушел вниз
                        if ($currentOrderItemTop['id'] < $adaptiveGridBottom) {
                            $currentOrderItem = $currentOrderItemTop;
                        // если курс ушел вверх
                        } elseif($currentOrderItemBottom['id'] > $adaptiveGridTop) {
                            $currentOrderItem = $currentOrderItemBottom;
                        }
                    }
                // если сетка симметричная
                } else {
                    foreach ($orderItems as $orderItem) {
                        if ($orderItem['pricePay']  < $avgCourse &&
                            $orderItem['priceSell'] > $avgCourse
                        ) {
                            $currentOrderItem = $orderItem;
                        }
                    }
                }
                if ($currentOrderItem !== null) {
                    // если курс вышел за границы подстеки то сдвигаем её
                    if ($currentOrderItem['id'] < $adaptiveGridBottom ||
                        $currentOrderItem['id'] > $adaptiveGridTop
                    ) {
                        // если курс ушел вниз
                        if ($currentOrderItem['id'] < $adaptiveGridBottom) {
                            echo 'Move down the grid.'. PHP_EOL;
                            if ($adaptiveGridBottom - $currentOrderItem['id'] > 1) {
                                // получаем отменяемый ордер из БД
                                $cancelOrderItem = $db->where('id', $adaptiveGridTop)->getOne('orderItems');
                                // получаем создаваемый ордер из БД
                                $createOrderItem = $db->where('id', $adaptiveGridBottom - 1)->getOne('orderItems');
                                // пытаемся отменить ордер
                                echo 'Cancel order: '. $cancelOrderItem['id'] .' ('. $cancelOrderItem['externalId'] .')'. PHP_EOL;
                                $tryCancel = 1;
                                do {
                                    // отправляем запрос к API на отмену ордера
                                    $apiResult = $apiClass->cancelOrder($cancelOrderItem['externalId']);
                                    echo json_encode(array('orderId' => $cancelOrderItem['id'], 'externalId' => $cancelOrderItem['externalId'], 'msg' => $apiResult)) . PHP_EOL;
                                    // если ордер успешно отменён
                                    if (( ! empty($apiResult['result']) && $apiResult['result'] == 'success') || (
                                        isset($apiResult['code']) && ($apiResult['code'] == 41 || $apiResult['code'] == 42)
                                    )) {
                                        // обновляем ордер в БД
                                        $db->where('id', $cancelOrderItem['id']);
                                        $db->update('orderItems', array(
                                            'externalId' => null,
                                            'locked' => 1,
                                            'course' => 'wait',
                                        ));
                                        // обновляем подсетку в БД
                                        $db->where('id', $adaptiveGridOrder['id']);
                                        $db->update('gridOrders', array('adaptiveGridTop' => $adaptiveGridTop - 1));
                                        // пытаемся создать ордер
                                        echo 'Create order: '. $createOrderItem['id'] . PHP_EOL;
                                        $tryCreate = 1;
                                        do {
                                            // отправляем запрос к API на создание ордера на продажу
                                            $apiResult = $apiClass->sellOrder($createOrderItem['priceSell'], $createOrderItem['amount']);
                                            echo json_encode(array('orderId' => $createOrderItem['id'], 'msg' => $apiResult)) . PHP_EOL;
                                            // если ордер успешно создан
                                            if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                                                // обновляем ордер в БД
                                                $db->where('id', $createOrderItem['id']);
                                                $db->update('orderItems', array(
                                                    'externalId' => $apiResult['id'],
                                                    'locked' => 0,
                                                    'course' => 'sell',
                                                ));
                                                // обновляем подсетку в БД
                                                $db->where('id', $adaptiveGridOrder['id']);
                                                $db->update('gridOrders', array('adaptiveGridBottom' => $adaptiveGridBottom - 1));

                                                break;
                                            }
                                            usleep(20000);
                                        } while ($tryCreate++ < 5);
                                        
                                        break;
                                    }
                                    usleep(20000);
                                } while ($tryCancel++ < 5);
                            }
                        // если курс ушел вверх
                        } else {
                            echo 'Move up the grid.'. PHP_EOL;
                            if ($currentOrderItem['id'] - $adaptiveGridTop > 1) {
                                // получаем отменяемый ордер из БД
                                $cancelOrderItem = $db->where('id', $adaptiveGridBottom)->getOne('orderItems');
                                // получаем создаваемый ордер из БД
                                $createOrderItem = $db->where('id', $adaptiveGridTop + 1)->getOne('orderItems');
                                // пытаемся отменить ордер
                                echo 'Cancel order: '. $cancelOrderItem['id'] .' ('. $cancelOrderItem['externalId'] .')'. PHP_EOL;
                                $tryCancel = 1;
                                do {
                                    // отправляем запрос к API на отмену ордера
                                    $apiResult = $apiClass->cancelOrder($cancelOrderItem['externalId']);
                                    echo json_encode(array('orderId' => $cancelOrderItem['id'], 'externalId' => $cancelOrderItem['externalId'], 'msg' => $apiResult)) . PHP_EOL;
                                    // если ордер успешно отменён
                                    if (( ! empty($apiResult['result']) && $apiResult['result'] == 'success') || (
                                        isset($apiResult['code']) && ($apiResult['code'] == 41 || $apiResult['code'] == 42)
                                    )) {
                                        // обновляем ордер в БД
                                        $db->where('id', $cancelOrderItem['id']);
                                        $db->update('orderItems', array(
                                            'externalId' => null,
                                            'locked' => 1,
                                            'course' => 'wait',
                                        ));
                                        // обновляем подсетку в БД
                                        $db->where('id', $adaptiveGridOrder['id']);
                                        $db->update('gridOrders', array('adaptiveGridBottom' => $adaptiveGridBottom + 1));
                                        // пытаемся создать ордер
                                        echo 'Create order: '. $createOrderItem['id'] . PHP_EOL;
                                        $tryCreate = 1;
                                        do {
                                            // отправляем запрос к API на создание ордера на продажу
                                            $apiResult = $apiClass->buyOrder($createOrderItem['pricePay'], $createOrderItem['amount']);
                                            echo json_encode(array('orderId' => $createOrderItem['id'], 'msg' => $apiResult)) . PHP_EOL;
                                            // если ордер успешно создан
                                            if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                                                // обновляем ордер в БД
                                                $db->where('id', $createOrderItem['id']);
                                                $db->update('orderItems', array(
                                                    'externalId' => $apiResult['id'],
                                                    'locked' => 0,
                                                    'course' => 'buy',
                                                ));
                                                // обновляем подсетку в БД
                                                $db->where('id', $adaptiveGridOrder['id']);
                                                $db->update('gridOrders', array('adaptiveGridTop' => $adaptiveGridTop + 1));

                                                break;
                                            }
                                            usleep(20000);
                                        } while ($tryCreate++ < 5);
                                        
                                        break;
                                    }
                                    usleep(20000);
                                } while ($tryCancel++ < 5);
                            }
                        }
                    }
                }
                // обновляем подсетку в БД
                $db->where('id', $adaptiveGridOrder['id']);
                $db->update('gridOrders', array(
                    'adaptiveTimer' => time() + 12,
                ));
            }
        }
    }

    sleep(1);
}