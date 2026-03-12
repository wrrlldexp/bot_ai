<?
namespace traderApi;

function get_ticker($coinCode){
    if($coinCode != 'btc' && $coinCode != 'ltc') {
    	throw new Exception("Не верный тип ".$coinCode, 1);
    }

	$url = 'http://newbot.loc/testServer/ticker.php';

    $out = file_get_contents($url);
    $out =  json_decode($out, true);

	return $out;
}


class apiClass {
	private $apiUrl    = 'http://newbot.loc/testServer/api.php';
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