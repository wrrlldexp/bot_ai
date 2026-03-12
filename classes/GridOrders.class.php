<?
namespace moneyBot;

class GridOrders {
	private $db;
	private $tableName = 'gridOrders';

	public function __construct() {
		global $db;
		$this->db = $db;
	}
	public function set($data) {
		$result = false;
		if(!empty($data['id'])) {
			$this->db->where ("id", $data['id']);
			$result = $this->db->getOne ($this->tableName, array('id','settingId','min','max','step','profit'));
		}

		if($result == false) {
			$this->db->insert ($this->tableName, $data);
		}else{
			$this->db->where ("id", $data['id']);
			$this->db->update ($this->tableName, $data);
		}
	}
	public function getAll() {
		$result = $this->db->get ($this->tableName, null, array('id','settingId','min','max','step','profit'));
		return $result;
		
	}
	public function get($id) {
		$this->db->where ("id", $id);
		$this->db->orderBy("id","asc");
		$result = $this->db->getOne ($this->tableName, array('id','settingId','min','max','step','profit'));
		return $result;
	}
	public function delete($id) {
		$this->db->where ("id", $id);
		$result = $this->db->delete($this->tableName);

	}
}

// раскладывает сетку на ордера
function getOrders($arParams) {
	$arReturn = array();

	for ($price = $arParams['min']; $price <= $arParams['max']+0.0001; $price += $arParams['step']) {
		$arReturn[] = array(
			'gridOrderId' => $arParams['id'],
			'pricePay'    => $price,
			'priceSell'   => $price + $arParams['profit']
		);
	}
	return $arReturn;
}