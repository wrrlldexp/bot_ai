<?
include 'autoload.php';

// $workerId = 2;
// $functionName = 'test';
// $data = array('test1'=>1, 'test2'=>2);


// print_r(getTask(1));
$objWorker = new moneyBot\Worker;

$objWorker->setTask(2, 'testEcho', array(
	'msg' => 'workerTest',
	'test2' => 2,
	'test3' => 3,
));
sleep(1);
$objWorker->setTask(2, 'testEcho', array(
	'msg' => 'workerTest2',
	'test2' => 2,
	'test3' => 3,
));

sleep(1);
$objWorker->setTask(2, 'testEcho', array(
	'msg' => 'workerTest3',
	'test2' => 2,
	'test3' => 3,
));
sleep(1);
$objWorker->setTask(2, 'exit', array(
	'msg' => 'workerTest3',
	'test2' => 2,
	'test3' => 3,
));


// print_r(getTask(1));
// endTask(1);
// print_r(getTask(1));
// var_dump($res);

// echo getStatus(1);


