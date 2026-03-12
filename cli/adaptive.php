<?php

include __DIR__ .'/../autoload.php';

$arConfig = array(
    'pidFile'        => __DIR__ .'/../pid/adaptive.pid',
    'logSystemError' => __DIR__ .'/../log/adaptive.syserror.log',
    'logOut'         => __DIR__ .'/../log/adaptive.out.log',
    'logError'       => __DIR__ .'/../log/adaptive.error.log',
);

runDaemon($arConfig);

while (true) {
    // выбираем из БД активные адаптивные сетки
    $adaptiveGridOrders = $db->where('strategy', array(5, 6), 'in')->where('active', 1)->get('gridOrders');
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
                    if ((string)$prepayBtcTail >= $adaptiveGridOrder['prepayAmount']) {
                        $prepayBtcTail -= $adaptiveGridOrder['prepayAmount'];
                        // сохраняем ID ордера как верхнюю границы подсетки
                        $adaptiveGridTop = $sellOrderItem['id'];
                        $db->where('id', $sellOrderItem['id'])->update('orderItems', array(
                            'prepay' => $adaptiveGridOrder['prepayAmount'],
                        ));
                    } else {
                        break;
                    }
                }
                // распределяем аванс по ордерам на покупку
                $prepayCnyTail = $adaptiveGridOrder['prepayCny'];
                foreach ($buyOrderItems as $buyOrderItem) {
                    // конвертируем аванс BTC в CNY по курсу покупки текущего ордера
                    $prepayAmountCny = $adaptiveGridOrder['prepayAmount'] * $buyOrderItem['pricePay'];
                    if ($prepayCnyTail >= $prepayAmountCny) {
                        $prepayCnyTail -= $prepayAmountCny;
                        // сохраняем ID ордера как нижнюю границы подсетки
                        $adaptiveGridBottom = $buyOrderItem['id'];
                        $db->where('id', $buyOrderItem['id'])->update('orderItems', array(
                            'prepay' => $adaptiveGridOrder['prepayAmount'],
                        ));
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
                    'prepayBtcTail'      => $prepayBtcTail,
                    'prepayCnyTail'      => $prepayCnyTail,
                ));
                sleep(5);
            // сдвигаем подсетку
            } else {
                // получаем все ордера принадлежащие сетке
                $orderItems = $db->where('gridOrderId', $adaptiveGridOrder['id'])->orderBy('id', 'desc')->get('orderItems');
                // получаем верхнюю и нижнюю границы подсетки
                $adaptiveGridTop    = $oldAdaptiveGridTop    = $adaptiveGridOrder['adaptiveGridTop'];
                $adaptiveGridBottom = $oldAdaptiveGridBottom = $adaptiveGridOrder['adaptiveGridBottom'];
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
                            $diff = $adaptiveGridBottom - $currentOrderItem['id'];
                            if ($diff > 1) {
                                // определяем сумму BTC аванса подстеки с учетом остатков от предыдущей операции
                                $prepayBtcTail = $adaptiveGridOrder['prepayBtcTail'];
                                // собираем капитализацию
                                $orderCapitalizations = array();
                                foreach ($orderItems as $orderItem) {
                                    if ($orderItem['id'] >= $adaptiveGridBottom &&
                                        $orderItem['id'] <= $adaptiveGridTop
                                    ) {
                                        $prepayBtcTail += $adaptiveGridOrder['prepayAmount'];
                                        $orderCapitalizations[] = $orderItem['amount'] - $adaptiveGridOrder['amount'];
                                        $db->where('id', $orderItem['id'])->update('orderItems', array(
                                            'amount' => $adaptiveGridOrder['amount'], // обнуляем капитализацию лота
                                            'prepay' => 0.00000000,
                                        ));
                                    }
                                }
                                $prepayBtc = $prepayBtcTail;
                                // повторно получаем все ордера принадлежащие сетке
                                $orderItems = $db->where('gridOrderId', $adaptiveGridOrder['id'])->orderBy('id', 'desc')->get('orderItems');
                                // сохраняем ID ордера как нижнюю границы подсетки
                                $adaptiveGridBottom = $currentOrderItem['id'] + 1;
                                // распределяем аванс по ордерам на продажу
                                foreach (array_reverse($orderItems) as $orderItem) {
                                    if ($orderItem['id'] >= $adaptiveGridBottom) {
                                        if ((string)$prepayBtcTail >= $adaptiveGridOrder['prepayAmount']) {
                                            $prepayBtcTail -= $adaptiveGridOrder['prepayAmount'];
                                            // сохраняем ID ордера как верхнюю границы подсетки
                                            $adaptiveGridTop = $orderItem['id'];
                                            echo '= '. $orderItem['id'] .' + '. ($orderItem['amount'] + $adaptiveGridOrder['prepayAmount'])
                                                .' ('. $orderItem['amount'] .' + '. $adaptiveGridOrder['prepayAmount'] .')'. PHP_EOL;
                                            $db->where('id', $orderItem['id'])->update('orderItems', array(
                                                'amount' => $adaptiveGridOrder['amount'] + array_pop($orderCapitalizations),
                                                'prepay' => $adaptiveGridOrder['prepayAmount'],
                                            ));
                                        } else {
                                            break;
                                        }
                                    }
                                }
                                // определяем новые ордера попавшие в подсеть, указываем необходимость перепродажи
                                foreach ($orderItems as $orderItem) {
                                    if ($orderItem['id'] >= $adaptiveGridBottom &&
                                        $orderItem['id'] <  $oldAdaptiveGridBottom
                                    ) {
                                        echo 'Add order: '. $orderItem['id'] .' ('. $orderItem['externalId'] .')'. PHP_EOL;
                                        $db->where('id', $orderItem['id']);
                                        $db->update('orderItems', array(
                                            'reSell' => 1,
                                        ));
                                    }
                                }
                                // обновляем подсетку в БД
                                $db->where('id', $adaptiveGridOrder['id']);
                                $db->update('gridOrders', array(
                                    'adaptiveGridTop'    => $adaptiveGridTop,
                                    'adaptiveGridBottom' => $adaptiveGridBottom,
                                    'prepayBtcTail'      => $prepayBtcTail,
                                ));
                                // переводим выпавшие из подсетки ордера в режим ожидания
                                foreach ($orderItems as $orderItem) {
                                    if ($orderItem['id'] >  $adaptiveGridTop &&
                                        $orderItem['id'] <= $oldAdaptiveGridTop
                                    ) {
                                        $db->where('id', $orderItem['id']);
                                        $db->update('orderItems', array(
                                            'externalId' => null,
                                            'reBuy'  => 0,
                                            'reSell' => 0,
                                            'prepay' => 0.00000000,
                                            'course' => 'wait',
                                        ));
                                    }
                                }
                                // отменяем выпавшие ордера на бирже
                                foreach ($orderItems as $orderItem) {
                                    if ($orderItem['id'] >  $adaptiveGridTop &&
                                        $orderItem['id'] <= $oldAdaptiveGridTop
                                    ) {
                                        echo 'Cancel order: '. $orderItem['id'] .' ('. $orderItem['externalId'] .')'. PHP_EOL;
                                        $try = 1;
                                        do {
                                            $apiResult = $apiClass->cancelOrder($orderItem['externalId']);
                                            echo json_encode(array('orderId' => $orderItem['id'], 'externalId' => $orderItem['externalId'], 'msg' => $apiResult)) . PHP_EOL;
                                            if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                                                break;
                                            }
                                            usleep(20000);
                                        } while ($try++ < 3);
                                    }
                                }
                                echo 'Diff: -'. ($diff - 1) . PHP_EOL;
                                echo 'Size: '. $adaptiveGridBottom .'-'. $adaptiveGridTop . PHP_EOL;
                                echo 'PrepayBtc: '. $prepayBtc . PHP_EOL;
                                echo 'PrepayBtcTail: '. $prepayBtcTail . PHP_EOL;
                            }
                        // если курс ушел вверх
                        } else {
                            echo 'Move up the grid.'. PHP_EOL;
                            $diff = $currentOrderItem['id'] - $adaptiveGridTop;
                            if ($diff > 1) {
                                // определяем сумму CNY аванса подстеки с учетом остатков от предыдущей операции
                                $prepayCnyTail = $adaptiveGridOrder['prepayCnyTail'];
                                // собираем капитализацию
                                $orderCapitalizations = array();
                                foreach ($orderItems as $orderItem) {
                                    if ($orderItem['id'] >= $adaptiveGridBottom &&
                                        $orderItem['id'] <= $adaptiveGridTop
                                    ) {
                                        $prepayCnyTail = $prepayCnyTail + ($adaptiveGridOrder['prepayAmount'] * $orderItem['pricePay']);
                                        $orderCapitalizations[] = $orderItem['amount'] - $adaptiveGridOrder['amount'];
                                        $db->where('id', $orderItem['id'])->update('orderItems', array(
                                            'amount' => $adaptiveGridOrder['amount'], // обнуляем капитализацию лота
                                            'prepay' => 0.00000000,
                                        ));
                                    }
                                }
                                $prepayCny = $prepayCnyTail;
                                // повторно получаем все ордера принадлежащие сетке
                                $orderItems = $db->where('gridOrderId', $adaptiveGridOrder['id'])->orderBy('id', 'desc')->get('orderItems');
                                // сохраняем ID ордера как верхнюю границы подсетки
                                $adaptiveGridTop = $currentOrderItem['id'] - 1;
                                // распределяем аванс по ордерам на покупку
                                foreach ($orderItems as $orderItem) {
                                    if ($orderItem['id'] <= $adaptiveGridTop) {
                                        // конвертируем аванс BTC в CNY по курсу покупки текущего ордера
                                        $prepayAmountCny = $adaptiveGridOrder['prepayAmount'] * $orderItem['pricePay'];
                                        if ($prepayCnyTail >= $prepayAmountCny) {
                                            $prepayCnyTail -= $prepayAmountCny;
                                            // сохраняем ID ордера как нижнюю границы подсетки
                                            echo '= '. $orderItem['id'] .' + '. ($orderItem['amount'] + $adaptiveGridOrder['prepayAmount'])
                                                .' ('. $orderItem['amount'] .' + '. $adaptiveGridOrder['prepayAmount'] .')'. PHP_EOL;
                                            $adaptiveGridBottom = $orderItem['id'];
                                            $db->where('id', $orderItem['id'])->update('orderItems', array(
                                                'amount' => $adaptiveGridOrder['amount'] + array_shift($orderCapitalizations),
                                                'prepay' => $adaptiveGridOrder['prepayAmount'],
                                            ));
                                        } else {
                                            break;
                                        }
                                    }
                                }
                                // определяем новые ордера попавшие в подсеть, указываем необходимость перекупки
                                foreach ($orderItems as $orderItem) {
                                    if ($orderItem['id'] <= $adaptiveGridTop &&
                                        $orderItem['id'] >  $oldAdaptiveGridTop
                                    ) {
                                        echo 'Add order: '. $orderItem['id'] .' ('. $orderItem['externalId'] .')'. PHP_EOL;
                                        $db->where('id', $orderItem['id']);
                                        $db->update('orderItems', array(
                                            'reBuy' => 1,
                                        ));
                                    }
                                }
                                // обновляем подсетку в БД
                                $db->where('id', $adaptiveGridOrder['id']);
                                $db->update('gridOrders', array(
                                    'adaptiveGridTop'    => $adaptiveGridTop,
                                    'adaptiveGridBottom' => $adaptiveGridBottom,
                                    'prepayCnyTail'      => $prepayCnyTail,
                                ));
                                // переводим выпавшие из подсетки ордера в режим ожидания
                                foreach ($orderItems as $orderItem) {
                                    if ($orderItem['id'] <  $adaptiveGridBottom &&
                                        $orderItem['id'] >= $oldAdaptiveGridBottom
                                    ) {
                                        $db->where('id', $orderItem['id']);
                                        $db->update('orderItems', array(
                                            'externalId' => null,
                                            'reBuy'  => 0,
                                            'reSell' => 0,
                                            'prepay' => 0.00000000,
                                            'course' => 'wait',
                                        ));
                                    }
                                }
                                // отменяем выпавшие ордера на бирже
                                foreach ($orderItems as $orderItem) {
                                    if ($orderItem['id'] <  $adaptiveGridBottom &&
                                        $orderItem['id'] >= $oldAdaptiveGridBottom
                                    ) {
                                        echo 'Cancel order: '. $orderItem['id'] .' ('. $orderItem['externalId'] .')'. PHP_EOL;
                                        $try = 1;
                                        do {
                                            $apiResult = $apiClass->cancelOrder($orderItem['externalId']);
                                            echo json_encode(array('orderId' => $orderItem['id'], 'externalId' => $orderItem['externalId'], 'msg' => $apiResult)) . PHP_EOL;
                                            if ( ! empty($apiResult['result']) && $apiResult['result'] == 'success') {
                                                break;
                                            }
                                            usleep(20000);
                                        } while ($try++ < 3);
                                    }
                                }
                                echo 'Diff: +'. ($diff - 1) . PHP_EOL;
                                echo 'Size: '. $adaptiveGridBottom .'-'. $adaptiveGridTop . PHP_EOL;
                                echo 'PrepayCny: '. $prepayCny . PHP_EOL;
                                echo 'PrepayCnyTail: '. $prepayCnyTail . PHP_EOL;
                            }
                        }
                    }
                }
                // обновляем подсетку в БД
                $db->where('id', $adaptiveGridOrder['id']);
                $db->update('gridOrders', array(
                    'adaptiveTimer' => time() + 15,
                ));
            }
        }
    }

    sleep(1);
}
