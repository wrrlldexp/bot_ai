<?
include '../autoload.php';

class workerTest extends PHPUnit_Framework_TestCase {
	public function testStart() {
		$objWorker = new moneyBot\Worker;
		$testWorkerId = 99;

		// добавляем воркера
		$this->assertTrue($objWorker->init($testWorkerId));
		$this->assertEquals($objWorker->getStatus($testWorkerId), 'wait');
		
		$jobs = array(
			array('function'=>'test1', 'data'=>array('param1'=>'param1_value')),
			array('function'=>'test2', 'data'=>array('param1'=>'param1_value2.1', 'param2'=>'param2_value2.2')),
		);

		foreach($jobs as $job) {
			$objWorker->setTask($testWorkerId, $job['function'], $job['data']);

			$this->assertEquals($objWorker->getStatus($testWorkerId), 'run');
			$this->assertEquals($objWorker->getTask($testWorkerId), array(
				'functionName' => $job['function'],
				'data'         => $job['data'],
			));

			$objWorker->endTask($testWorkerId);
			$this->assertEquals($objWorker->getStatus($testWorkerId), 'wait');
			$this->assertEquals($objWorker->getTask($testWorkerId), array(
				'functionName' => false,
				'data' => false,
			));
		}
		
		// удаляем воркер
		$this->assertTrue($objWorker->remove($testWorkerId));
	}
}