<?
include '../autoload.php';

class cliStartTest extends PHPUnit_Framework_TestCase {
    private $testTasksWait = array(
        array('id'=>1, 'pay' => 11, 'sell' => 12, 'course' => 'wait', 'gridOrderId' => 1),
        array('id'=>6, 'pay' => 16, 'sell' => 17, 'course' => 'wait', 'gridOrderId' => 1),
        array('id'=>3, 'pay' => 13, 'sell' => 14, 'course' => 'wait', 'gridOrderId' => 1),
        array('id'=>2, 'pay' => 12, 'sell' => 13, 'course' => 'wait', 'gridOrderId' => 1),
        array('id'=>4, 'pay' => 14, 'sell' => 15, 'course' => 'wait', 'gridOrderId' => 1),
        array('id'=>5, 'pay' => 15, 'sell' => 16, 'course' => 'wait', 'gridOrderId' => 1),
    );

    // если цена ниже сетки - выстроить сетку вверх
    public function testWaitOne() {
        $objSheduler = new \moneyBot\Sheduler;

        $objSheduler->setTime(array('buy' => 1, 'sell' => 2));

        $testTasks = $this->testTasksWait;
        while($task = array_shift($testTasks)) {
            $objSheduler->setTask($task);
        }
        $objSheduler->sortTask();

        $this->assertEquals($objSheduler->getTask(), array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 3, 'pay' => 13, 'sell' => 14, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 4, 'pay' => 14, 'sell' => 15, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 5, 'pay' => 15, 'sell' => 16, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 6, 'pay' => 16, 'sell' => 17, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertFalse($objSheduler->getTask());
        $this->assertFalse($objSheduler->getTask());
    }
    // если цены выше сетки - выстроить сетку вниз
    public function testWaitTwo() {
        $objSheduler = new \moneyBot\Sheduler;

        $objSheduler->setTime(array('buy' => 20, 'sell' => 21));

        $testTasks = $this->testTasksWait;
        while($task = array_shift($testTasks)) {
            $objSheduler->setTask($task);
        }
        $objSheduler->sortTask();

        $this->assertEquals($objSheduler->getTask(), array('id' => 6, 'pay' => 16, 'sell' => 17, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 5, 'pay' => 15, 'sell' => 16, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 4, 'pay' => 14, 'sell' => 15, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 3, 'pay' => 13, 'sell' => 14, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertFalse($objSheduler->getTask());
        $this->assertFalse($objSheduler->getTask());
    }
    // проверка сортировки сетки - если цена поменялась
    public function testWaitThree() {
        $objSheduler = new \moneyBot\Sheduler;

        $testTasks = $this->testTasksWait;
        while($task = array_shift($testTasks)) {
            $objSheduler->setTask($task);
        }
        $objSheduler->sortTask();
        
        $objSheduler->setTime(array('buy' => 1, 'sell' => 2));
        $this->assertEquals($objSheduler->getTask(), array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 3, 'pay' => 13, 'sell' => 14, 'course' => 'wait', 'gridOrderId' => 1));

        $objSheduler->setTime(array('buy' => 20, 'sell' => 21));
        $this->assertEquals($objSheduler->getTask(), array('id' => 6, 'pay' => 16, 'sell' => 17, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 5, 'pay' => 15, 'sell' => 16, 'course' => 'wait', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 4, 'pay' => 14, 'sell' => 15, 'course' => 'wait', 'gridOrderId' => 1));
        
        $this->assertFalse($objSheduler->getTask());
        $this->assertFalse($objSheduler->getTask());
    }
    // проверка корректности сортировки сетки - если цена в середине
    public function testWaitFour() {
        $objSheduler = new \moneyBot\Sheduler;

        $objSheduler->setTime(array('buy' => 13.6, 'sell' => 13.7));

        $testTasks = $this->testTasksWait;
        while($task = array_shift($testTasks)) {
            $objSheduler->setTask($task);
        }
        $objSheduler->sortTask();

        $this->assertEquals($objSheduler->getTask(), array('id' => 3, 'pay' => 13, 'sell' => 14, 'course' => 'wait', 'gridOrderId' => 1)); //0.7
        $this->assertEquals($objSheduler->getTask(), array('id' => 4, 'pay' => 14, 'sell' => 15, 'course' => 'wait', 'gridOrderId' => 1)); //1.4
        $this->assertEquals($objSheduler->getTask(), array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'wait', 'gridOrderId' => 1)); //1.7
        $this->assertEquals($objSheduler->getTask(), array('id' => 5, 'pay' => 15, 'sell' => 16, 'course' => 'wait', 'gridOrderId' => 1)); //2.4
        $this->assertEquals($objSheduler->getTask(), array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'wait', 'gridOrderId' => 1)); //2.7
        $this->assertEquals($objSheduler->getTask(), array('id' => 6, 'pay' => 16, 'sell' => 17, 'course' => 'wait', 'gridOrderId' => 1)); 
        $this->assertFalse($objSheduler->getTask());
        $this->assertFalse($objSheduler->getTask());
    }


    // проверка корректности сортировки сетки - если цена в середине
    public function testActiveGrid() {
        $objSheduler = new \moneyBot\Sheduler;

        $objSheduler->setTime(array('buy' => 1, 'sell' => 2));

        $objSheduler->setTask(array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'pay', 'gridOrderId' => 1));
        $objSheduler->setTask(array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'pay', 'gridOrderId' => 1));
        $objSheduler->setTask(array('id' => 3, 'pay' => 13, 'sell' => 14, 'course' => 'pay', 'gridOrderId' => 1));
        $objSheduler->setTask(array('id' => 4, 'pay' => 14, 'sell' => 15, 'course' => 'pay', 'gridOrderId' => 1));
        $objSheduler->setTask(array('id' => 5, 'pay' => 15, 'sell' => 16, 'course' => 'pay', 'gridOrderId' => 1));
        $objSheduler->setTask(array('id' => 6, 'pay' => 16, 'sell' => 17, 'course' => 'pay', 'gridOrderId' => 1));
        $objSheduler->sortTask();

        $this->assertEquals($objSheduler->getTask(), array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'pay', 'gridOrderId' => 1)); //2.7
        $this->assertEquals($objSheduler->getTask(), array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'pay', 'gridOrderId' => 1)); //1.7
        $this->assertEquals($objSheduler->getTask(), array('id' => 3, 'pay' => 13, 'sell' => 14, 'course' => 'pay', 'gridOrderId' => 1)); //0.7
        $this->assertEquals($objSheduler->getTask(), array('id' => 4, 'pay' => 14, 'sell' => 15, 'course' => 'pay', 'gridOrderId' => 1)); //1.4
        $this->assertEquals($objSheduler->getTask(), array('id' => 5, 'pay' => 15, 'sell' => 16, 'course' => 'pay', 'gridOrderId' => 1)); //2.4
        $this->assertEquals($objSheduler->getTask(), array('id' => 6, 'pay' => 16, 'sell' => 17, 'course' => 'pay', 'gridOrderId' => 1)); //3.4
        $this->assertFalse($objSheduler->getTask());
        $this->assertFalse($objSheduler->getTask());

        $objSheduler->updateActiveGrid(1, true);
        $objSheduler->setResultTask(array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'pay', 'gridOrderId' => 1));
        $objSheduler->setResultTask(array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'pay', 'gridOrderId' => 1));
        $this->assertFalse($objSheduler->getTask());
        
        $objSheduler->updateActiveGrid(1, false);
        $this->assertEquals($objSheduler->getTask(), array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'remove', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'remove', 'gridOrderId' => 1));


        $objSheduler->updateActiveGrid(1, true);
        $objSheduler->setResultTask(array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'pay', 'gridOrderId' => 1));
        $objSheduler->setResultTask(array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'pay', 'gridOrderId' => 2));
        $objSheduler->setResultTask(array('id' => 3, 'pay' => 13, 'sell' => 14, 'course' => 'pay', 'gridOrderId' => 1));
        $this->assertFalse($objSheduler->getTask());

        $objSheduler->updateActiveGrid(1, false);
        $this->assertEquals($objSheduler->getTask(), array('id' => 1, 'pay' => 11, 'sell' => 12, 'course' => 'remove', 'gridOrderId' => 1));
        $this->assertEquals($objSheduler->getTask(), array('id' => 3, 'pay' => 13, 'sell' => 14, 'course' => 'remove', 'gridOrderId' => 1));
        $this->assertFalse($objSheduler->getTask());
        
        $objSheduler->updateActiveGrid(2, false);
        $this->assertEquals($objSheduler->getTask(), array('id' => 2, 'pay' => 12, 'sell' => 13, 'course' => 'remove', 'gridOrderId' => 2));
        $this->assertFalse($objSheduler->getTask());
    }
}