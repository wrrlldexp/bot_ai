<?
namespace traderApi;

function get_ticker($coinCode){
    if($coinCode != 'btc' && $coinCode != 'ltc') {
    	throw new Exception("Не верный тип ".$coinCode, 1);
    }

	$url = 'http://api.huobi.com/staticmarket/ticker_'.$coinCode.'_json.js';

    $out = file_get_contents($url);
    echo $out;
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
		do {
			$err = false;
			$tResult = $this->httpRequest($this->apiUrl, $pParams);
			if(!empty($tResult['code']) && $tResult['code'] == 71) {
				$logArr = $pParams;
				unset($logArr['access_key'], $logArr['sign'], $logArr['created']);
				sendSocketNew(array('subscriber' => 'logger', 'data' => array('msg' => 'Error code 71. Url: '. $this->apiUrl .'. Params: '.json_encode($logArr))));
				unset($logArr);

				usleep(20000); // задержка на 0,02с
				$err = true;
			}
		} while ($err == true);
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
		$tParams['amount'] = intval($amount * pow(10, 4)) / pow(10, 4);

		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}
	public function buyOrderMarket($amount) {
		$tParams = $extra = array();
		$tParams['method'] = 'buy_market';
		$tParams['coin_type'] = '1';
		$tParams['amount'] = intval($amount * pow(10, 2)) / pow(10, 2);

		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}

	public function sellOrder($price, $amount) {
		$tParams = $extra = array();
		$tParams['method'] = 'sell';
		$tParams['coin_type'] = '1';
		$tParams['price'] = $price;
		$tParams['amount'] = intval($amount * pow(10, 4)) / pow(10, 4);

		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}
	public function sellOrderMarket($amount) {
		$tParams = $extra = array();
		$tParams['method'] = 'sell_market';
		$tParams['coin_type'] = '1';
		$tParams['amount'] = intval($amount * pow(10, 4)) / pow(10, 4);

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
	public function getLatestOrderList() {
		$tParams = $extra = array();
		$tParams['method'] = 'get_new_deal_orders';
		$tParams['coin_type'] = 1; // 1 btc, 2 ltc

		// no sign signature sample
		// $extra['test'] = 'test';
		$tResult = $this->send2api($tParams, $extra);
		return $tResult;
	}
}