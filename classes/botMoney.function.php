<?
namespace botMoney;
global $db;

function run($coinCode) {
	global $db;

	$localTimeStart = microtime(true);
	$tickerResult = \traderApi\get_ticker($coinCode);
	$localTimeStop = microtime(true);
	if(!empty($tickerResult)) {
		$saveResult = array(
			'buy'        => $tickerResult['ticker']['buy'],
			'sell'       => $tickerResult['ticker']['sell'],
			'remoteTime' => $tickerResult['time'],
		);
		$saveResult['localTimeStart'] = $localTimeStart;
		$saveResult['localTimeStop']  = $localTimeStop;
		$db->insert('coin_'.$coinCode, $saveResult);

		sendSocketNew(array(
			'subscriber' => 'base',
			'data' => array(
				'command'  => 'course',
				'coinCode' => $coinCode,
				'msg'      => $saveResult,
			),
			'reply' => true,
		));

	}
}
function get($coinCode) {
	global $db;
	$tableName = 'coin_'.$coinCode;

	$db->orderBy('remoteTime', 'desc');
	$db->orderBy('id', 'desc');
	$result = $db->getOne($tableName);

	return $result;
}
function clear($coinCode) {
	global $db;
	$tableName = 'coin_'.$coinCode;

	$db->orderBy('id', 'desc');
	$result = $db->getOne($tableName);
	$maxId = $result['id'];
	
	$db->where('id', $maxId-10, '<');
	$db->delete($tableName);
	unset($result, $maxId);
}