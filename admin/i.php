<?

include '../autoload.php';

echo '<pre>';


$gridOrder = $db->where('id', 419)->getOne('gridOrders');

var_dump($gridOrder, $gridOrder['cantSell'] == 0, $gridOrder['cantBuy'] == 0);


exit;

$orders = array(
    array('amount' => 0.15),
    array('amount' => 0.133),
    array('amount' => 0.1),
    array('amount' => 0.12),
    array('amount' => 0.131),
    array('amount' => 0.1),
    array('amount' => 0.134),
);


var_dump($orders);


$orderCapitalizations = array();
$orderWithoutCapitalizations = array();

foreach ($orders as $order) {
    $orderCapitalizations[] = $order['amount'] - 0.1;
    $orderWithoutCapitalizations[]['amount'] = 0.1;
}


var_dump($orderCapitalizations, $orderWithoutCapitalizations);

$orders = array();

foreach (array_reverse($orderWithoutCapitalizations) as $order) {
    $orders[]['amount'] = $order['amount'] + array_pop($orderCapitalizations);
}

var_dump($orders);

exit;


$user = $db->where('id', 3)->getOne('users');

$userAccounts   = array();
$userAccountIds = array();
foreach ($db->where('userId', $user['id'])->get('settingUsers') as $userAccount) {
    $userAccounts[$userAccount['settingId']] = $userAccount;
    $userAccountIds[] = $userAccount['settingId'];
}

$accounts = $db->where('id', $userAccountIds, 'in')->get('setting');


var_dump($user, $userAccountIds, $accounts);


var_dump($db->join('setting', 'settingUsers.settingId = setting.id', 'LEFT')->where('userId', $user['id'])
    ->get('settingUsers'));



exit;



// var_dump($db->where('param', 'telegramHour')->getValue('config', 'value'));


// echo date_default_timezone_get() . PHP_EOL;
// echo date("d.m.y H:i:s"). PHP_EOL;

// date_default_timezone_set('Europe/Moscow');
// echo date("d.m.y H:i:s"). PHP_EOL;

// date("H"); // 24


// $dayOfWeek = date("w");
// $dayOfWeek = $dayOfWeek == 0 ? 7 : $dayOfWeek;
// echo $dayOfWeek. PHP_EOL;

// date_default_timezone_set('Asia/Chongqing');
// echo date("d.m.y H:i:s"). PHP_EOL;




// $user = $db->where('id', 4)->getOne('users');

// $dayOfWeek = date("w");
// $dayOfWeek = $dayOfWeek == 0 ? 7 : $dayOfWeek;

// var_dump($user, in_array($dayOfWeek, json_decode($user['reports'], true)));


// exit;


// $orderItems = $db->where('gridOrderId', 363)->orderBy('id', 'desc')->get('orderItems');



// $course = botMoney\get('btc');
// $avgCourse = ($course['buy'] + $course['sell']) / 2;
// $currentOrderItem = null;
// foreach ($orderItems as $orderItem) {
    // if ($orderItem['pricePay']  < $avgCourse &&
        // $orderItem['priceSell'] > $avgCourse
    // ) {
        // $currentOrderItem[] = $orderItem;
    // }
// }

// var_dump($currentOrderItem, reset($currentOrderItem), end($currentOrderItem));


// exit;

// $data = json_decode(file_get_contents('http://mobilesports.ru/limp.php?q=https://api.telegram.org/bot258451319:AAEa2vparSHANHDYmrcqnXyTVgtf8oqX9NA/getUpdates'), true);
// var_dump($data);

header('Content-type: text/html; charset=utf-8');
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_URL, 'https://api.telegram.org/bot258451319:AAEa2vparSHANHDYmrcqnXyTVgtf8oqX9NA/getUpdates');
    curl_setopt($ch, CURLOPT_PROXY, '92.38.93.195:4040');
    curl_setopt($ch, CURLOPT_PROXYUSERPWD, 'usr2299342:ps22991469653342');
    
    if ($apiResult = curl_exec($ch)) {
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
                        echo $chatUsername .'|'. $chatId . PHP_EOL;
                    }
                }
            }
        }
    }
    
    curl_close($ch);


exit;



$setting = $db->where('id', 2)->getOne('setting');

$apiClass = new traderApi\apiClass;
$apiClass->setApiKey($setting['apiKey']);
$apiClass->setSecretKey($setting['secretKey']);

echo '<pre>';
var_dump($apiClass->getOrderId(1557678163));

die;


foreach (array(
    1444652188,
    1444590512,
    1444520193,
) as $id) {
    $db->where('externalId', $id);
    $db->update('orderItems', array(
        'externalId' => null,
        'reBuy'  => 0,
        'reSell' => 0,
        'prepay' => 0.00000000,
        'course' => 'wait',
    ));
    echo 'Cancel order: '. $id . PHP_EOL;
    $apiResult = $apiClass->cancelOrder($id);
    echo json_encode(array('id' => $id, 'msg' => $apiResult)) . PHP_EOL;
    if (isset($apiResult['code']) && $apiResult['code'] == 1) {
        echo json_encode(array('id' => $id, 'msg' => $apiResult)) . PHP_EOL;
    }
}



die;

echo '<pre>';

$setting = $db->where('id', 3)->getOne('setting');

$apiClass = new traderApi\apiClass;
$apiClass->setApiKey($setting['apiKey']);
$apiClass->setSecretKey($setting['secretKey']);


// var_dump($apiClass->getOrderId($_GET['id']));

var_dump($apiClass->cancelOrder(1439809113));
var_dump($apiClass->cancelOrder(1440559894));
var_dump($apiClass->cancelOrder(1440454701));
var_dump($apiClass->cancelOrder(1440424354));


die;


$db->where('id', $_GET['id']);
$adaptiveGridOrder = $db->getOne('gridOrders');
$adaptiveGridTop    = $adaptiveGridOrder['adaptiveGridTop'];
$adaptiveGridBottom = $adaptiveGridOrder['adaptiveGridBottom'];


$setting = $db->where('id', $adaptiveGridOrder['settingId'])->getOne('setting');

$apiClass = new traderApi\apiClass;
$apiClass->setApiKey($setting['apiKey']);
$apiClass->setSecretKey($setting['secretKey']);

echo '
<table cellpadding="7" border="2">
    <tr>
        <td>ID</td>
        <td>AMOUNT</td>
    </tr>
';

$apiOrders = $apiClass->getOrderList();

var_dump(count($apiOrders));

foreach ($orderItems = $db->where('gridOrderId', $adaptiveGridOrder['id'])->orderBy('id', 'desc')->get('orderItems') as $orderItem) {
    if ($orderItem['id'] >= $adaptiveGridBottom &&
        $orderItem['id'] <= $adaptiveGridTop
    ) {
        $apiOrder = $apiClass->getOrderId($orderItem['externalId']);
        echo '<tr>';
        echo '<td>'. $orderItem['id'] .'</td>';
        echo '<td>'. $apiOrder['id'] .'</td>';
        echo '<td>'. $apiOrder['order_amount'] .'</td>';
        echo '</tr>';
    }
}

echo '</table>';

// die;


// $orderItems = $db->where('gridOrderId', $adaptiveGridOrder['id'])->orderBy('id', 'desc')->get('orderItems');
// $currentOrderItem = $db->where('id', 163248)->getOne('orderItems');
// $prepayBtcTail = $adaptiveGridOrder['prepayBtcTail'];

// foreach ($orderItems as $orderItem) {
    // if ($orderItem['id'] >= $adaptiveGridBottom &&
        // $orderItem['id'] <= $adaptiveGridTop
    // ) {
        // $prepayBtcTail += $adaptiveGridOrder['prepayAmount'];
    // }
// }

// foreach (array_reverse($orderItems) as $orderItem) {
    // if ($orderItem['id'] >= $currentOrderItem['id']) {

        // if (bccomp($prepayBtcTail, $adaptiveGridOrder['prepayAmount']) !== -1) {
            
            
            // $prepayBtcTail = bcsub($prepayBtcTail, $adaptiveGridOrder['prepayAmount'], 4);
            // echo $prepayBtcTail .'<br>';
            // $adaptiveGridTop = $orderItem['id'];
        // } else {
            // break;
        // }
    // }
// }



// var_dump($prepayBtcTail);

// die;


// $setting = $db->where('id', $adaptiveGridOrder['settingId'])->getOne('setting');

// $apiClass = new traderApi\apiClass;
// $apiClass->setApiKey($setting['apiKey']);
// $apiClass->setSecretKey($setting['secretKey']);

echo '
<table cellpadding="7" border="2">
    <tr>
        <td>ID</td>
        <td>AMOUNT</td>
    </tr>
';

$apiOrders = $apiClass->getOrderList();

var_dump(count($apiOrders));

foreach ($apiOrders as $apiOrder) {
    // $apiResult = $apiClass->cancelOrder($apiOrder['id']);
    // if ($apiOrder['order_amount'] >= $adaptiveGridOrder['amount'] + $adaptiveGridOrder['prepayAmount']) {
        if ($dbOrder = $db->where('externalId', $apiOrder['id'])->where('gridOrderId', $adaptiveGridOrder['id'])->getOne('orderItems')) {
            if ($adaptiveGridBottom > $dbOrder['id'] || $adaptiveGridTop < $dbOrder['id']) {
                echo '<tr>';
                echo '<td><b style="color:red">'. $apiOrder['id'] .'</b></td>';
                echo '<td><b style="color:red">'. $apiOrder['order_amount'] .'</b></td>';
                echo '</tr>';
            } else {
                echo '<tr>';
                echo '<td style="color:green"><b>'. $apiOrder['id'] .'</b></td>';
                echo '<td style="color:green"><b>'. $apiOrder['order_amount'] .'</b></td>';
                echo '</tr>';
            }
        } else {
            echo '<tr>';
            echo '<td>'. $apiOrder['id'] .'</td>';
            echo '<td>'. $apiOrder['order_amount'] .'</td>';
            echo '</tr>';
        }
    // }
}

echo '</table>';

die;


// $currentOrderItem = $db->where('id', 158280)->getOne('orderItems');



// echo '<br>MOVE DOWN<br><br>';

// $i = 0;

// foreach (array_reverse($orderItems) as $orderItem) {
    // if ($orderItem['id'] > $currentOrderItem['id']) {
        // if ($i <= 10) {
            // echo $orderItem['id'] .'<br>';
        // }
        
        // ++$i;
    // }
// }


// echo '<br>MOVE UP<br><br>';

// $i = 0;

// foreach ($orderItems as $orderItem) {
    // if ($orderItem['id'] < $currentOrderItem['id']) {
        // if ($i <= 10) {
            // echo $orderItem['id'] .'<br>';
        // }
        
        // ++$i;
    // }
// }

// die;


$course = \botMoney\get('btc');
$sellOrderItems = array();
$buyOrderItems  = array();
foreach ($orderItems as $orderItem) {
    if ($orderItem['pricePay'] < $course['sell']) {
        $buyOrderItems[]  = $orderItem;
    } elseif ($orderItem['priceSell'] > $course['buy']) {
        $sellOrderItems[] = $orderItem;
    }
}

$prepayBtcTail = $adaptiveGridOrder['prepayBtc'];


echo 'SELL<br><br>';


foreach (array_reverse($sellOrderItems) as $sellOrderItem) {
    if ((string)$prepayBtcTail >= $adaptiveGridOrder['prepayAmount']) {
        $prepayBtcTail -= $adaptiveGridOrder['prepayAmount'];
        $adaptiveGridTop = $sellOrderItem['id'];
        echo $sellOrderItem['id'] .'<br>';
    } else {
        break;
    }
}

echo 'BUY<br><br>';

$prepayCnyTail = $adaptiveGridOrder['prepayCny'];
foreach ($buyOrderItems as $buyOrderItem) {
    $prepayAmountCny = $adaptiveGridOrder['prepayAmount'] * $buyOrderItem['pricePay'];
    if ($prepayCnyTail >= $prepayAmountCny) {
        $prepayCnyTail -= $prepayAmountCny;
        $adaptiveGridBottom = $buyOrderItem['id'];
        echo $buyOrderItem['id'] .'<br>';
    } else {
        break;
    }
}

echo '<pre>';

var_dump($adaptiveGridTop, $adaptiveGridBottom);

die;

$db->where('id', 185);
$adaptiveGridOrder = $db->getOne('gridOrders');

$btc = 0;
$cny = 0;

foreach ($db->where('gridOrderId', $adaptiveGridOrder['id'])->get('orderItems') as $orderItem) {
    if ($orderItem['amount'] > $adaptiveGridOrder['amount']) {
        $prepayBtc = $orderItem['amount'] - $adaptiveGridOrder['amount'];
        $btc = $btc +  $prepayBtc;
        $cny = $cny + ($prepayBtc * $orderItem['pricePay']);
        
    }
}


echo 'BTC PREPAY: '. $btc .'<br>';
echo 'CNY PREPAY: '. $cny .'<br>';


die;

$db->where('id', 172);
$adaptiveGridOrder = $db->getOne('gridOrders');

$setting = $db->where('id', $adaptiveGridOrder['settingId'])->getOne('setting');
// подключаемся к API
$apiClass = new traderApi\apiClass;
$apiClass->setApiKey($setting['apiKey']);
$apiClass->setSecretKey($setting['secretKey']);

echo '<pre>';

// $apiResult = $apiClass->cancelOrder(1315419799);
// var_dump($apiResult);

foreach ($apiClass->getOrderList() as $apiOrder) {
    if ($apiOrder['order_amount'] > $adaptiveGridOrder['amount']) {
        var_dump($apiOrder);
    }
}

die;

$currentOrderItem = null;
$course = \botMoney\get('btc');
$avgCourse = 3300; // ($course['buy'] + $course['sell']) / 2;

$db->where('id', 172);
$adaptiveGridOrder = $db->getOne('gridOrders');

if ($avgCourse >= $adaptiveGridOrder['min'] &&
    $avgCourse <= $adaptiveGridOrder['max']) {
    foreach ($db->where('gridOrderId', $adaptiveGridOrder['id'])->get('orderItems') as $orderItem) {
        if ($orderItem['pricePay']  < $avgCourse &&
            $orderItem['priceSell'] > $avgCourse
        ) {
            $currentOrderItem = $orderItem;
        }
    }
}

var_dump($currentOrderItem);

die;

echo '<pre>';

// $functionFile = realpath(__DIR__.'/../daemonFunctions/orderAdd.function.php');

// include $functionFile;

// orderAdd(array('id' => 45820));

// die;

// sendSocketNew(array(
    // 'subscriber' => 'base',
    // 'data' => array(
        // 'command' => 'reset',
        // 'id'      => 45825,
    // ),
    // 'reply' => false,
// ));

// die;

$db->where('id', 132);
$result['orderGrid'] = $db->getOne('gridOrders');

$db->where('id', 4);
$result['setting'] = $db->getOne('setting');

$apiClass = new \traderApi\apiClass;
$apiClass->setApiKey($result['setting']['apiKey']);
$apiClass->setSecretKey($result['setting']['secretKey']);

foreach ($apiClass->getOrderList() as $apiOrder) {
    $order = $db->where('externalId', $apiOrder['id'])->where('gridOrderId', 132)->getOne('orderItems');
    
    if ($order && $apiOrder['order_amount'] > $result['orderGrid']['amount']) {
        if ($result['orderGrid']['adaptiveGridBottom'] > $order['id'] || $result['orderGrid']['adaptiveGridTop'] < $order['id']) {
            // $apiResult = $apiClass->cancelOrder($order['externalId']);
            
            // if ($apiResult['result'] == 'success') {
                // $db->where('id', $order['id']);
                // $db->update('orderItems', array(
                    // 'externalId' => null,
                    // 'course' => 'wait'
                // ));
            // }
            
            var_dump($apiOrder);
        }
    }
}

// var_dump($apiClass->getOrderList());

die;

sendSocketNew(array(
    'subscriber' => 'base',
    'data' => array(
        'command' => 'reset',
        'id'      => $result['gridOrder']['id'],
    ),
    'reply' => false,
));

var_dump($db->where('strategy', array(5, 6), 'in')->where('active', 1)->get('gridOrders'));

die;

var_dump(200 / 2787 / 10);

$orderItems = $db->where('gridOrderId', 117)->get('orderItems');

$totalProfit = 0;
$totalProfit2 = 0;
foreach ($orderItems as $orderItem) {
echo $orderItem['amount'] - 0.01 .'<br>';
    if ($orderItem['amount'] > 0.01) {
        $totalProfit += $orderItem['amount'] - 0.01;
        $totalProfit2 = bcadd($totalProfit2, $orderItem['amount'] - 0.01, 8);
    }
}

var_dump($totalProfit, $totalProfit2, $totalProfit / 6, bcdiv($totalProfit2, 6, 8) );

die;



            
            


$orderItems = $db->where('gridOrderId', 115)->get('orderItems');

$orderItemIds = array();
foreach ($orderItems as $orderItem) {
    $orderItemIds[] = $orderItem['id'];
}

$topId    = max($orderItemIds);
$bottomId = min($orderItemIds);

$max = 15;
$id  = 22625;

if ($max % 2 == 0) {
    $top    = $id + ($max / 2);
    $bottom = $id - ($max / 2 - 1);
} else {
    $top    = $id + intval($max / 2);
    $bottom = $id - intval($max / 2);
}

$totalProfit = 0;
foreach ($orderItems as $orderItem) {
    if ($orderItem['amount'] > 0.01) {
        $totalProfit += $orderItem['amount'] - 0.01;
    }
}

if ($top > $topId) {
    $max -= $top - $topId;
    $top  = $topId;
}
if ($bottom < $bottomId) {
    $max    -= $bottomId - $bottom;
    $bottom  = $bottomId;
}

var_dump($max, $bottom, $top);

$course = botMoney\get('btc');

$prepay = $totalProfit + (100 / $course['sell']);
$prepay = intval(($prepay / $max) * pow(10, 8)) / pow(10, 8);

// var_dump($prepay);

                    foreach ($orderItems as $orderItem) {
                    // echo $orderItem['id'] . '<br>';
                        if ($bottom <= $orderItem['id'] && $top >= $orderItem['id']) {
                            echo $orderItem['id'] . '<br>';
                        }
                    }


// var_dump(range($bottom, $top));

// var_dump($topId, $top, $bottom, $bottomId);

// function getAdaptiveGrid($orders, $course, $max)
// {
    // $avgCourse = ($course['buy'] + $course['sell']) / 2;
    // $avgOrder = null;

    // foreach ($orders as $order) {
        // if ($order['pricePay']  < $avgCourse &&
            // $order['priceSell'] > $avgCourse
        // ) {
            // $avgOrder = $order;
        // }
    // }

    // if ($avgOrder) {
        // if ($max % 2 == 0) {
            // $up   = $avgOrder['id'] + ($max / 2);
            // $down = $avgOrder['id'] - ($max / 2 - 1);
        // } else {
            // $up   = $avgOrder['id'] + intval($max / 2);
            // $down = $avgOrder['id'] - intval($max / 2);
        // }

        // return array($down, $up, $avgOrder, $avgCourse);
    // }

    // return null;
// }


// $max = 12;

// $course = botMoney\get('btc');
// $orders = $db->where('gridOrderId', 104)->get('orderItems');


// var_dump(getAdaptiveGrid($orders, $course, $max));



// $avgCourse = ($price['buy'] + $price['sell']) / 2;

// $avgOrder = array();

// foreach ($orders as $order) {
    // if ($order['pricePay'] < $avgCourse && $order['priceSell'] > $avgCourse) {
        // $avgOrder = $order;
    // }
// }

// if ($max % 2 == 0) {
    // $up   = $avgOrder['id'] + ($max / 2);
    // $down = $avgOrder['id'] - ($max / 2 - 1);
// } else {
    // $up   = $avgOrder['id'] + intval($max / 2);
    // $down = $avgOrder['id'] - intval($max / 2);
// }



// var_dump($avgCourse, $avgOrder, $down, $up);

// echo '<pre>';

// $price = \botMoney\get('btc');

// $db->where('gridOrderId', 99);
// $orders = $db->get('orderItems');


// $avgCourse = ($price['buy'] + $price['sell']) / 2;

// $avgOrders = array();

// foreach ($orders as $order) {
    // if ($order['pricePay'] < $avgCourse && $order['priceSell'] > $avgCourse) {
        // $avgOrders[] = $order;
    // }
// }


// var_dump($avgCourse, $avgOrders);


// echo '----<br>';



// var_dump($orders);

// echo '<pre>';

// $time = microtime(true);

// $log = readTickerLog(__DIR__.'/../log/ticker.out.log', $_GET['start'] ? $_GET['start'] : 1, $_GET['stop'] ? $_GET['stop'] : 9999999999);

// printf('%s<br>====<br>', number_format((microtime(true) - $time) * 1000, 3));

// var_dump(count($log));



// var_dump(readTickerLog(__DIR__.'/../log/ticker.out.log', $_GET['start'] ? $_GET['start'] : 1, $_GET['stop'] ? $_GET['stop'] : 9999999999));
