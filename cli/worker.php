<?
include __DIR__.'/../autoload.php';

$workerId  = $argv[1];

$arConfig = array(
	'logSystemError' => __DIR__.'/../log/worker.'.$workerId.'.syserror.log',
	'logOut'         => __DIR__.'/../log/worker.'.$workerId.'.out.log',
	'logError'       => __DIR__.'/../log/worker.'.$workerId.'.error.log',
	'pidFile'        => realpath(__DIR__.'/../pid').'/worker.'.$workerId.'.pid',
);

runDaemon($arConfig);

$sockPath = '/tmp/worker'.$workerId.'.sock';
$socket = socketCreate($sockPath);
sendSocketNew(array('subscriber' => 'logger', 'data' => array('msg' => 
	'start worker '.$workerId
)));
sendSocketNew(array(
  'subscriber' => 'base',
  'data' => array(
    'command' => 'worker',
    'id'      => $workerId,
    'msg'     => 'start',
  ),
  'reply' => false,
));

$stop = false;
while($stop==false) {
	if($conn = stream_socket_accept($socket)) {
		$arData = getSocketNew($conn);
		fclose($conn);

		if($arData['method'] == 'stop') {
			$stop = true;
		}else{
			$functionName = $arData['method'];
			$task = $arData['task'];

			if(!function_exists($functionName)) {
				$functionFile = realpath(__DIR__.'/../daemonFunctions/'.$functionName.'.function.php');
				if(!is_file($functionFile))
					throw new Exception("Не найдена функция для демона: ".$functionName, 1);
				
				include $functionFile;
			}
			$return = $functionName($task);

			if(!empty($return)) {
				sendSocketNew(array('subscriber' => 'logger', 'data' => array('msg' => 
					'worker.'.$workerId.' command '.json_encode($arData).' return '.json_encode($return)
				)));
			}else{
				// sendSocketNew(array('subscriber' => 'logger', 'data' => array('msg' => 
					// 'worker.'.$workerId.' command '.json_encode($arData). ' return empty'
				// )));
			}
			sendSocketNew(array(
				'subscriber' => 'base',
				'data' => array(
					'command' => 'worker',
					'id'      => $workerId,
					'msg'     => $arData,
				),
				'reply' => true,
			));
		}
	}
}

sendSocketNew(array(
	'subscriber' => 'logger',
	'data' => array('msg' => 'stop worker '.$workerId),
));
