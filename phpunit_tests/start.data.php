<?
// эти тесты затирают данные, потому применять с осторожностью
include '../autoload.php';
class cliSettingTest extends PHPUnit_Framework_TestCase {
	public function testSettingBase() {
		$testSetting1 = array(
			'id' => 1000,
			'name'   => 'nameSetting1',
			'apiKey' => 'key1',
			'secret' => 'secretKey1',
		);
		$testSetting2 = array(
			'id' => 1001,
			'name'   => 'nameSetting2',
			'apiKey' => 'key2',
			'secret' => 'secretKey2',
		);

		$objSetting = new moneyBot\Setting;
		
		// проверка добавления 
		$objSetting->set($testSetting1);
		$objSetting->set($testSetting2);
		$this->assertEquals($objSetting->get($testSetting1['id']), $testSetting1);
		$this->assertEquals($objSetting->get($testSetting2['id']), $testSetting2);

		// проверка удаления 
		$objSetting->delete($testSetting1['id']);
		$objSetting->delete($testSetting2['id']);
		$this->assertNull($objSetting->get($testSetting1['id']));
		$this->assertNull($objSetting->get($testSetting2['id']));

		// проверка полного цикла - добавление, обновление, удаление
		$objSetting->set($testSetting1);
		$this->assertEquals($objSetting->get($testSetting1['id']), $testSetting1);

		$testSettingNew = $testSetting2;
		$testSettingNew['id'] = $testSetting1['id'];
		$objSetting->set($testSettingNew);
		
		$this->assertEquals($objSetting->get($testSettingNew['id']), $testSettingNew);
		$objSetting->delete($testSettingNew['id']);
		$this->assertNull($objSetting->get($testSettingNew['id']));

		// проверка вывода списка
		$objSetting->set($testSetting1);
		$this->assertEquals($objSetting->getAll(), array($testSetting1));
		$objSetting->set($testSetting2);
		$this->assertEquals($objSetting->getAll(), array($testSetting1, $testSetting2));
		$objSetting->delete($testSetting1['id']);
		$this->assertEquals($objSetting->getAll(), array($testSetting2));
		$objSetting->delete($testSetting2['id']);
		$this->assertEquals($objSetting->getAll(), array());
	}
	public function testOrderGridBase() {
		$testOrderGrid1 = array(
			'id'		=> 1000,
			'settingId' => 1000, 
			'min'	   => 10,
			'max'	   => 20,
			'step'	  => 1,
			'profit'	=> 1,
		);
		$testOrderGrid2 = array(
			'id'		=> 1001,
			'settingId' => 1001, 
			'min'	   => 1,
			'max'	   => 10,
			'step'	  => 1,
			'profit'	=> 1,
		);

		$objGridOrder = new moneyBot\GridOrders;

		// проверка добавления 
		$objGridOrder->set($testOrderGrid1);
		$objGridOrder->set($testOrderGrid2);
		$this->assertEquals($objGridOrder->get($testOrderGrid1['id']), $testOrderGrid1);
		$this->assertEquals($objGridOrder->get($testOrderGrid2['id']), $testOrderGrid2);

		// проверка удаления 
		$objGridOrder->delete($testOrderGrid1['id']);
		$objGridOrder->delete($testOrderGrid2['id']);
		$this->assertNull($objGridOrder->get($testOrderGrid1['id']));
		$this->assertNull($objGridOrder->get($testOrderGrid2['id']));

		// проверка полного цикла - добавление, обновление, удаление
		$objGridOrder->set($testOrderGrid1);
		$this->assertEquals($objGridOrder->get($testOrderGrid1['id']), $testOrderGrid1);

		$testOrderGridNew = $testOrderGrid2;
		$testOrderGridNew['id'] = $testOrderGrid1['id'];
		$objGridOrder->set($testOrderGridNew);
		
		$this->assertEquals($objGridOrder->get($testOrderGridNew['id']), $testOrderGridNew);
		$objGridOrder->delete($testOrderGridNew['id']);
		$this->assertNull($objGridOrder->get($testOrderGridNew['id']));

		// проверка вывода списка
		$objGridOrder->set($testOrderGrid1);
		$this->assertEquals($objGridOrder->getAll(), array($testOrderGrid1));
		$objGridOrder->set($testOrderGrid2);
		$this->assertEquals($objGridOrder->getAll(), array($testOrderGrid1, $testOrderGrid2));
		$objGridOrder->delete($testOrderGrid1['id']);
		$this->assertEquals($objGridOrder->getAll(), array($testOrderGrid2));
		$objGridOrder->delete($testOrderGrid2['id']);
		$this->assertEquals($objGridOrder->getAll(), array());

	}
	public function testOrderItemsBase() {
		$testOrderItem1 = array(
			'id' => 1000,
			'gridOrderId' => 2000,
			'externalId' => 3000,
			'pricePay' => '15.00',
			'priceSell' => '16.00',
			'course' => 'wait',
			'status' => 'wait',
		);
		$testOrderItem2 = array(
			'id' => 1001,
			'gridOrderId' => 2001,
			'externalId' => 3001,
			'pricePay' => '25.00',
			'priceSell' => '26.00',
			'course' => 'wait',
			'status' => 'wait',
		);

		$objOrderItems = new moneyBot\OrderItems;

		// проверка добавления 
		$objOrderItems->set($testOrderItem1);
		$objOrderItems->set($testOrderItem2);
		$this->assertEquals($objOrderItems->get($testOrderItem1['id']), $testOrderItem1);
		$this->assertEquals($objOrderItems->get($testOrderItem2['id']), $testOrderItem2);

		// проверка удаления 
		$objOrderItems->delete($testOrderItem1['id']);
		$objOrderItems->delete($testOrderItem2['id']);
		$this->assertNull($objOrderItems->get($testOrderItem1['id']));
		$this->assertNull($objOrderItems->get($testOrderItem2['id']));

		// проверка полного цикла - добавление, обновление, удаление
		$objOrderItems->set($testOrderItem1);
		$this->assertEquals($objOrderItems->get($testOrderItem1['id']), $testOrderItem1);

		$testOrderItemNew = $testOrderItem2;
		$testOrderItemNew['id'] = $testOrderItem1['id'];
		$objOrderItems->set($testOrderItemNew);
		
		$this->assertEquals($objOrderItems->get($testOrderItemNew['id']), $testOrderItemNew);
		$objOrderItems->delete($testOrderItemNew['id']);
		$this->assertNull($objOrderItems->get($testOrderItemNew['id']));

		// проверка вывода списка
		$objOrderItems->set($testOrderItem1);
		$this->assertEquals($objOrderItems->getAll(), array($testOrderItem1));
		$objOrderItems->set($testOrderItem2);
		$this->assertEquals($objOrderItems->getAll(), array($testOrderItem1, $testOrderItem2));
		$objOrderItems->delete($testOrderItem1['id']);
		$this->assertEquals($objOrderItems->getAll(), array($testOrderItem2));
		$objOrderItems->delete($testOrderItem2['id']);
		$this->assertEquals($objOrderItems->getAll(), array());

	}
	public function testOrderItemLogsBase() {
		$testOrderItem1 = array(
			'id' => 1000,
			'orderItemId' => 1000,
		);
		$testOrderItem2 = array(
			'id' => 1001,
			'orderItemId' => 1001,
		);

		$objOrderItemLog = new moneyBot\OrderItemLogs;
		// проверка добавления 
		$objOrderItemLog->set($testOrderItem1);
		$objOrderItemLog->set($testOrderItem2);

		$resultItemLog1 = $objOrderItemLog->get($testOrderItem1['id']);
		$this->assertTrue(array_key_exists('time', $resultItemLog1));
		unset($resultItemLog1['time']);
		$this->assertEquals($resultItemLog1, $testOrderItem1);

		$resultItemLog2 = $objOrderItemLog->get($testOrderItem1['id']);
		$this->assertTrue(array_key_exists('time', $resultItemLog2));
		unset($resultItemLog2['time']);
		$this->assertEquals($resultItemLog2, $testOrderItem1);


		// проверка удаления 
		$objOrderItemLog->delete($testOrderItem1['id']);
		$objOrderItemLog->delete($testOrderItem2['id']);
		$this->assertNull($objOrderItemLog->get($testOrderItem1['id']));
		$this->assertNull($objOrderItemLog->get($testOrderItem2['id']));

		// проверка вывода списка
		$objOrderItemLog->set($testOrderItem1);
		$result = $objOrderItemLog->getAll();
		unset($result[0]['time']);
		$this->assertEquals($result, array($testOrderItem1));

		$objOrderItemLog->set($testOrderItem2);
		$result = $objOrderItemLog->getAll();
		unset($result[0]['time']);
		unset($result[1]['time']);
		$this->assertEquals($result, array($testOrderItem1, $testOrderItem2));

		$objOrderItemLog->delete($testOrderItem1['id']);
		$result = $objOrderItemLog->getAll();
		unset($result[0]['time']);
		$this->assertEquals($result, array($testOrderItem2));
		
		$objOrderItemLog->delete($testOrderItem2['id']);
		$this->assertEquals($objOrderItemLog->getAll(), array());

	}
}