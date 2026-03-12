<?
echo 'apiKey: ';
$apiKey = fgets(STDIN, 255);
echo 'secretKey: ';
$secretKey = fgets(STDIN, 255);

$apiKey = trim($apiKey);
$secretKey = trim($secretKey);

$objApi = new apiClass;
$objApi->setApiKey($apiKey);
$objApi->setSecretKey($secretKey);
$accInfo = $objApi->getAccountInfo();

$objTimer = new timer;


if(!empty($accInfo['code'])) {
	echo 'ошибка подключения к серверу, проверьте apiKey и secretKey';
	print_r($accInfo);
	exit;
}

echo <<<OUT
Один цикл - это запрос курса, ордер на покупку и продажу выше/ниже на 100 юаней на btc
Далее запрос обоих ордеров и отмена обоих
Чем больше циклов - тем соответственно точнее измерение

Внимание: отменять выполнение нельзя, иначе зависнуть могут до двух ордеров

OUT;

echo 'Кол-во циклов [100]: ';
$countForPays = fgets(STDIN, 255);
$countForPays = (int)$countForPays;
if($countForPays < 1) $countForPays = 100;


for($i=1; $i<=$countForPays; $i++) {
	printf("\rЦикл: %3d/%3d", $i, $countForPays);
	// usleep(100000);
	
	$startTime = microtime(true);
	$arTicker = get_ticker('btc');
	$objTimer->setTime('get_ticker', microtime(true)-$startTime);
	if(empty($arTicker['ticker']['buy'])) {
		print_r($arTicker);
		throw new Exception("Неверный ответ от сервера тикетов", 1);
		exit;
	}
	$buy = $arTicker['ticker']['buy'];
	$sell = $arTicker['ticker']['sell'];
	
	// var_dump($buy); exit;
	$buyId = buyOrder($sell - 100);
	$check = checkOrder($buyId);
	// print_r($check);
	cancelOrder($buyId);
	
	$sellId = sellOrder($buy + 100);
	$check = checkOrder($sellId);
	cancelOrder($sellId);

}
echo "\rГотово                              ",PHP_EOL,PHP_EOL;
printReport($objTimer);



function buyOrder($price) {
	global $objTimer, $objApi;
	$amount = 0.01;
	
	$orderId = false;

	while(!$orderId) {
		$startTime = microtime(true);
		$return  = $objApi->buyOrder($price, $amount);
		$objTimer->setTime('buy', microtime(true)-$startTime);
		
		if(!empty($return['id'])) {
			$orderId = $return['id'];
		}else{
			$objTimer->setFail();
		}
	}


	return $orderId;
}
function sellOrder($price) {
	global $objTimer, $objApi;
	$amount = 0.01;
	
	$orderId = false;
	
	while(!$orderId) {
		$startTime = microtime(true);
		$return  = $objApi->sellOrder($price, $amount);
		$objTimer->setTime('sell', microtime(true)-$startTime);
		
		if(!empty($return['id'])) {
			$orderId = $return['id'];
		}else{
			$objTimer->setFail();
		}
	}
	
	return $orderId;
}
function cancelOrder($orderId) {
	global $objTimer, $objApi;

	$status = false;
	
	while(empty($status)) {
		$startTime = microtime(true);
		$return = $objApi->cancelOrder($orderId);
		$objTimer->setTime('cancel', microtime(true)-$startTime);
		$status = $return['result'];
		if(empty($status)) {
			$objTimer->setFail();
		}
	}
	
	return $status;
}
function checkOrder($orderId) {
	global $objTimer, $objApi;

	$checkOrderId = false;
	
	while(!$checkOrderId) {
		$startTime = microtime(true);
		$return = $objApi->getOrderId($orderId);
		$objTimer->setTime('check', microtime(true)-$startTime);
		
		if(!empty($return['id'])) {
			$checkOrderId = $return['id'];
		}else{
			$objTimer->setFail();
		}
	}
	return $return;
}
function printReport($objTimer) {
	$result = $objTimer->getTime();

$report = <<<REPORT
=== Запрос курса ===
Кол-во проходов: %s
Минимальное время: %s
Максимальное время: %s
Среднее время: %s

=== Выставление ордера на покупку === 
Кол-во проходов: %s
Минимальное время: %s
Максимальное время: %s
Среднее время: %s

=== Выставление ордера на продажу === 
Кол-во проходов: %s
Минимальное время: %s
Максимальное время: %s
Среднее время: %s

=== Проверка статуса ордера === 
Кол-во проходов: %s
Минимальное время: %s
Максимальное время: %s
Среднее время: %s

=== Отмена ордера === 
Кол-во проходов: %s
Минимальное время: %s
Максимальное время: %s
Среднее время: %s

=== Ошибки === 
Общее кол-во запросов к апи (кроме запроса к курсу): %s
Из них ошибочных: %s

REPORT;
	printf ($report
		, $result['get_ticker']['count']
		, $result['get_ticker']['min']
		, $result['get_ticker']['max']
		, $result['get_ticker']['avg']

		, $result['buy']['count']
		, $result['buy']['min']
		, $result['buy']['max']
		, $result['buy']['avg']

		, $result['sell']['count']
		, $result['sell']['min']
		, $result['sell']['max']
		, $result['sell']['avg']

		, $result['check']['count']
		, $result['check']['min']
		, $result['check']['max']
		, $result['check']['avg']

		, $result['cancel']['count']
		, $result['cancel']['min']
		, $result['cancel']['max']
		, $result['cancel']['avg']
		
		, $objTimer->getCountAll()
		, $objTimer->getCountFail()

	);

}


class timer {
	private $timer = array();
	private $countAll = 0;
	private $countFail = 0;

	public function setFail() {
		$this->countFail++;
		$this->countAll++;
	}

	public function setTime($name, $value) {
		if($name != 'get_ticker') {
			$this->countAll++;
		}

		if(!array_key_exists($name, $this->timer)) {
			$this->timer[$name] = array(
				'min'   => $value,
				'max'   => $value,
				'summ'  => $value,
				'count' => 1
			);
		}else{
			$this->timer[$name]['min'] = min($this->timer[$name]['min'], $value);
			$this->timer[$name]['max'] = max($this->timer[$name]['max'], $value);
			$this->timer[$name]['summ'] += $value;
			$this->timer[$name]['count']++;
		}
	}
	public function getTime() {
		foreach ($this->timer as &$value) {
			$value['avg'] = $value['summ']/$value['count'];
		}
		unset($value);
		return $this->timer;
	}
	public function getCountAll() {
		return $this->countAll;
	}
	public function getCountFail() {
		return $this->countFail;
	}
}




function get_ticker($coinCode){
    if($coinCode != 'btc' && $coinCode != 'ltc') {
    	throw new Exception("Не верный тип ".$coinCode, 1);
    }

	$url = 'http://api.huobi.com/staticmarket/ticker_'.$coinCode.'_json.js';

    $out = file_get_contents($url);
    $out =  json_decode($out, true);

	return $out;
}
class apiClass {
	private $apiUrl    = 'https://api.huobi.com/apiv3';
	private $secretKey = false;
	private $apiKey    = false;
	private $startTime = false;

	public function setStartTime($startTime) {
		$this->startTime = $startTime;
	}
	public function setSecretKey($secretKey) {
		$this->secretKey = $secretKey;
	}
	public function setApiKey($apiKey) {
		$this->apiKey = $apiKey;
	}

	private function httpRequest($pUrl, $pData){
		$tCh = curl_init();
		if($pData){
			is_array($pData) && $pData = http_build_query($pData);
			curl_setopt($tCh, CURLOPT_POST, true);
			curl_setopt($tCh, CURLOPT_POSTFIELDS, $pData);
		}
		curl_setopt($tCh, CURLOPT_HTTPHEADER, array("Content-type: application/x-www-form-urlencoded"));
		curl_setopt($tCh, CURLOPT_URL, $pUrl);
		curl_setopt($tCh, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($tCh, CURLOPT_SSL_VERIFYPEER, false);
		$tResult = curl_exec($tCh);
		curl_close($tCh);
		$tmp = json_decode($tResult, 1);
		if($tmp) {
			$tResult = $tmp;
		}
		return $tResult;
	}

	private  function createSign($pParams = array()){
		$pParams['secret_key'] = $this->secretKey;
		ksort($pParams);
		$tPreSign = http_build_query($pParams);
		// echo $tPreSign;
		$tSign = md5($tPreSign);
		return strtolower($tSign);
	}

	public function send2api($pParams, $extra = array()) {
		$pParams['access_key'] = $this->apiKey;
		if($this->startTime == false) {
			$pParams['created'] = time();
		}else{
			$pParams['created'] = $this->startTime;
			$this->startTime = false;
		}
		$pParams['sign'] = $this->createSign($pParams);
		if($extra) {
			$pParams = array_merge($pParams, $extra);
		}
		// print_r($pParams); exit;
		$tResult = $this->httpRequest($this->apiUrl, $pParams);
		return $tResult;
	}

	public function getAccountInfo(){
		$tParams = $extra = array();
		$tParams['method'] = 'get_account_info';
		// no sign signature sample
		// $extra['test'] = 'test';
		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}
	public function getOrderList() {
		$tParams = $extra = array();
		$tParams['method'] = 'get_orders';
		$tParams['coin_type'] = 1; // 1 btc, 2 ltc

		// no sign signature sample
		// $extra['test'] = 'test';
		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}
	public function getOrderId($orderId) {
		$tParams = $extra = array();
		$tParams['method'] = 'order_info';
		$tParams['coin_type'] = '1';
		$tParams['id'] = $orderId;
		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}

	public function buyOrder($price, $amount) {
		$tParams = $extra = array();
		$tParams['method'] = 'buy';
		$tParams['coin_type'] = '1';
		$tParams['price'] = $price;
		$tParams['amount'] = $amount;

		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}
	public function sellOrder($price, $amount) {
		$tParams = $extra = array();
		$tParams['method'] = 'sell';
		$tParams['coin_type'] = '1';
		$tParams['price'] = $price;
		$tParams['amount'] = $amount;

		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}
	public function cancelOrder($orderId) {
		$tParams = $extra = array();
		$tParams['method'] = 'cancel_order';
		$tParams['coin_type'] = '1';
		$tParams['id'] = $orderId;

		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}
}

