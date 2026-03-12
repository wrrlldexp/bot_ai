<?php

if ($argv[0] != __FILE__) {
	die('Ошибка. Для правильной идентификации в админке необходимо запускать скрипт с полным путем');
}

include __DIR__ .'/../autoload.php';

$pidFile = __DIR__ .'/../pid/base.pid';
if (is_file($pidFile)) {
	die ('процесс уже запущен');
}

$arConfig = array(
	'pidFile'        => $pidFile,
	'logSystemError' => __DIR__ .'/../log/base.syserror.log',
	'logOut'         => __DIR__ .'/../log/base.out.log',
	'logError'       => __DIR__ .'/../log/base.error.log',
);

runDaemon($arConfig);

$sockPath = '/tmp/base.sock';
$socket = socketCreate($sockPath);

// запускаем логгер
system('php -f '. __DIR__ .'/logger.php');

// запускаем адаптивку
system('php -f '. __DIR__ .'/adaptive.php');
system('php -f '. __DIR__ .'/adaptive2.php');
system('php -f '. __DIR__ .'/course.php');

// запускаем статистику
system('php -f '. __DIR__ .'/statistic.php');

// запускаем уведомления
system('php -f '. __DIR__ .'/notification.php');

// запускаем воркеры
for ($tickerId = 1; $tickerId <= COUNT_PROCESS_TIKERS; $tickerId++) {
	system('php -f '. __DIR__ .'/ticker.php btc '. $tickerId);
}

sleep(1);
// запускаем воркеры
$sleepWorker = array();
for ($workerId = 1; $workerId <= COUNT_PROCESS_WORKERS; $workerId++) {
	system('php -f '. __DIR__ .'/worker.php '. $workerId);
	// $sleepWorker[] = $workerId;
}
sleep(1);

// наполнение планировщика
$objSheduler = new \moneyBot\Sheduler;
$db->where('course', 'wait');
$db->orWhere('course', 'buy');
$db->orWhere('course', 'sell');
$db->orWhere('course', 'remove');
$rows = $db->get('orderItems');

foreach ($rows as $row) {
	$row['pay'] = $row['pricePay'];
	$row['sell'] = $row['priceSell'];
	unset($row['pricePay'], $row['priceSell']);
	$objSheduler->setTask($row);
}

$stop = false;
while ($stop == false) {
	if($conn = stream_socket_accept($socket)) {
		$arData = getSocketNew($conn);

		switch ($arData['command']) {
			case 'course': 
				$result = $objSheduler->setTime($arData['msg'], true);
				if ($result == false) break;

				$countSleepWorker = count($sleepWorker);
				for ($i = 0; $i < $countSleepWorker; $i++) {
					if ($task = $objSheduler->getTask()) {
						$workerId = array_shift($sleepWorker);

						switch ($task['course']) {
							case 'wait':
								$method = 'orderAdd';
								break;
							case 'buy':
								$method = 'orderCheck';
								break;
							case 'sell':
								$method = 'orderCheck';
								break;
							case 'remove':
								$method = 'orderRemove';
								break;
						}
						sendSocketNew(array(
							'subscriber' => 'worker'.$workerId,
							'data' => array(
								'method'=>$method,
								'task' => $task,
							)
						));
					} else {
						break;
					}
				}
				break;
		
			case 'worker':

				if($arData['msg'] != 'start') {
					$result = $arData['msg'];

					$task['id'] = -1;
					if ($result['method'] != 'orderRemove') {
						if ( ! empty($result['task']['id'])) {
							$db->where('id', $result['task']['id']);
							$task = $db->getOne('orderItems');
						}
						if ($task['id'] == $result['task']['id']) {
							$task['pay'] = $task['pricePay'];
							$task['sell'] = $task['priceSell'];
							unset($task['pricePay'], $task['priceSell']);
							$objSheduler->setResultTask($task);
						}
					}
				}

				$task = $objSheduler->getTask();
				if (empty($task)) {
					$sleepWorker[] = $arData['id'];
				} else {
					switch ($task['course']) {
						case 'wait':
							$method = 'orderAdd';
							break;
						case 'buy':
							$method = 'orderCheck';
							break;
						case 'sell':
							$method = 'orderCheck';
							break;
						case 'remove':
							$method = 'orderRemove';
							break;
					}
					sendSocketNew(array(
						'subscriber' => 'worker'.$arData['id'],
						'data' => array(
							'method'=>$method,
							'task' => $task,
						)
					));
				}
				break;
			case 'grid_active':
				$objSheduler->updateActiveGrid($arData['id'], true);

				$db->where('gridOrderId', $arData['id']);
				$tasks = $db->get('orderItems');

				foreach ($tasks as $task) {
					$task['pay'] = $task['pricePay'];
					$task['sell'] = $task['priceSell'];
					unset($task['pricePay'], $task['priceSell']);

					$objSheduler->setTask($task);
				}
				break;

			case 'grid_unactive':
				$objSheduler->updateActiveGrid($arData['id'], false);
				break;

			case 'stop':
				$stop = true;
				break;
				
		}

		@fwrite($conn, 'ok'.PHP_EOL);
		fclose($conn);
	}
}

socketRemove($sockPath, $socket);

for ($tickerId = 1; $tickerId <= COUNT_PROCESS_TIKERS; $tickerId++) {
	$tickerPid = file_get_contents('../pid/price.btc.'. $tickerId .'.pid');
	posix_kill($tickerPid, 3);
	unlink('../pid/price.btc.'. $tickerId .'.pid');
}

for ($workerId = 1; $workerId <= COUNT_PROCESS_WORKERS; $workerId++) {
	sendSocketNew(array(
		'subscriber' => 'worker'.$workerId,
		'data' => array(
			'method'=>'stop',
		)
	));
	unlink('../pid/worker.'. $workerId .'.pid');
}

// останавливаем адаптивку
$adaptivePid = file_get_contents('../pid/adaptive.pid');
posix_kill($adaptivePid, 3);
unlink('../pid/adaptive.pid');
$adaptivePid = file_get_contents('../pid/adaptive2.pid');
posix_kill($adaptivePid, 3);
unlink('../pid/adaptive2.pid');
$coursePid = file_get_contents('../pid/course.pid');
posix_kill($coursePid, 3);
unlink('../pid/course.pid');

// останавливаем статистику
$statisticPid = file_get_contents('../pid/statistic.pid');
posix_kill($statisticPid, 3);
unlink('../pid/statistic.pid');

// останавливаем уведомления
$statisticPid = file_get_contents('../pid/notification.pid');
posix_kill($statisticPid, 3);
unlink('../pid/notification.pid');

sleep(2);
// останавливаем логгер
sendSocketNew(array('subscriber' => 'logger', 'data' => array('msg' => 'stop')));

unlink('../pid/logger.pid');
unlink('../pid/base.pid');
