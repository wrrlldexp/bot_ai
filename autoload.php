<?
if(!is_file(__DIR__.'/config.php')) {
	die ('Не найден config.php');
}
include __DIR__.'/config.php';

include __DIR__.'/classes/MysqliDb.class.php';
global $db;
$db = new \MysqliDb (DB_HOST, DB_USER, DB_PASS, DB_BASE);

if(defined('TEST_BOT') && TEST_BOT == true) {
	include __DIR__.'/classes/api.test.class.php';
}else{
	include __DIR__.'/classes/api.class.php';
}
include __DIR__.'/classes/botMoney.function.php';
include __DIR__.'/classes/moneyGrid.funcion.php';
include __DIR__.'/classes/Worker.class.php';

include __DIR__.'/classes/Setting.class.php';
include __DIR__.'/classes/GridOrders.class.php';
include __DIR__.'/classes/OrderItems.class.php';
include __DIR__.'/classes/OrderItemLogs.class.php';
include __DIR__.'/classes/Sheduler.class.php';

function runDaemon($arConfig) {
	$child_pid = pcntl_fork();
	if ($child_pid) {
	    // Выходим из родительского, привязанного к консоли, процесса
	    exit();
	}elseif($child_pid == -1) {
		throw new Exception("Ошибка создания демона", 1);
	}

	// Делаем основным процессом дочерний.
	posix_setsid();

	ini_set('error_log', $arConfig['logSystemError']);
	fclose(STDIN);
	fclose(STDOUT);
	fclose(STDERR);
	$GLOBALS['STDIN'] = fopen('/dev/null', 'r');
	$GLOBALS['STDOUT'] = fopen($arConfig['logOut'], 'ab');
	$GLOBALS['STDERR'] = fopen($arConfig['logError'], 'ab');
	file_put_contents($arConfig['pidFile'], getmypid());
}
function stopDaemon($pidFile) {
	if(isDaemonActive($pidFile)) {
		$pid = file_get_contents($pidFile);
		posix_kill($pid,3);
		unlink($pidFile);
	}
}
function checkDaemon($arConfig) {
	if(!isDaemonActive($arConfig['pidFile'])) {
		runDaemon($arConfig);
	}
}
function isDaemonActive($pidFile) {
    if( is_file($pidFile) ) {
        $pid = file_get_contents($pidFile);
        //проверяем на наличие процесса
        if(posix_kill($pid,0)) {
            //демон уже запущен
            return true;
        } else {
            //pid-файл есть, но процесса нет 
            if(!unlink($pidFile)) {
                //не могу уничтожить pid-файл. ошибка
                exit(-1);
            }
        }
    }
    return false;
}

function socketCreate($sockPath) {
	@unlink($sockPath);

	$socket = stream_socket_server(
	    'unix://'.$sockPath,
	    $errno,
	    $errstr,
	    STREAM_SERVER_BIND | STREAM_SERVER_LISTEN
	) or die ('fail socket');
	return $socket;
}
function socketRemove($sockPath, $socket) {
	fclose($socket);
	unlink($sockPath);
}

function sendSocketNew($params) {
	$fp = stream_socket_client("unix:///tmp/".$params['subscriber'].".sock", $errno, $errstr, 30);
	if ($fp) {
		fwrite($fp, json_encode($params['data']).PHP_EOL);
	}
	$return = true;
	if(!empty($params['reply'])) {
		$return = fgets($fp);
	}
	fclose($fp);
	return $return;
}
function getSocketNew($conn) {
	$inStr   = fgets($conn);
	$msgData = trim($inStr);
	$arData  = json_decode($msgData, true);
	return $arData;
}
function readTickerLog($logFile, $start = 1, $stop = 9999999999) {
    $lines = array();
    foreach (file($logFile) as $line) {
        $_ = json_decode($line, true);
        if (($start && $_['remoteTime'] >= $start) &&
            ($stop  && $_['remoteTime'] <= $stop)
        ) {
            $lines[] = $_;
        }
    }
    return $lines;
}