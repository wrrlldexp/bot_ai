<?
include __DIR__.'/../autoload.php';
$arConfig = array(
	'pidFile'        => __DIR__.'/../pid/logger.pid',
	'logSystemError' => __DIR__.'/../log/logger.syserror.log',
	'logOut'         => __DIR__.'/../log/logger.out.log',
	'logError'       => __DIR__.'/../log/logger.error.log',
);
runDaemon($arConfig);

$sockPath = '/tmp/logger.sock';
$socket = socketCreate($sockPath);
echo 'start logger', PHP_EOL;

$stop = false;
while($stop==false) {
	if($conn = stream_socket_accept($socket)) {
		$result = getSocketNew($conn); 
		fclose($conn);

		echo number_format(microtime(true), 4), ' :: ', $result['msg'], PHP_EOL;

		if($result['msg'] == 'stop') {
			$stop = true;
		}
	}
}

socketRemove($sockPath, $socket);