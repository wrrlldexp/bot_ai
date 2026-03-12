<?
include 'autoload.php';

$result['setting'] = $db->getOne('setting');

$apiClass = new \traderApi\apiClass;
$apiClass->setApiKey($result['setting']['apiKey']);
$apiClass->setSecretKey($result['setting']['secretKey']);


//$orderList = $apiClass->cancelOrder('731569169');
//$orderList = $apiClass->getOrderId('734901020');

$orderList = $apiClass->getOrderList();
$count=0;
foreach($orderList as $orderItem) {
//	$apiClass->cancelOrder($orderItem['id']);
	$count++;
}


 print_r($orderList);
echo 'удалено '.$count.' ордеров';


$db->update('orderItems', array(
//	'date_create' => null,
	'externalId' => null,
));

// $db->where('gridOrderId', 12);
$db->update('orderItems', array(
	'course' => 'unactive',
));

