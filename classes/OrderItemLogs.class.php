<?
namespace moneyBot;

class OrderItemLogs {
	private $db;
	private $tableName = 'orderItemLogs';

	public function __construct() {
		global $db;
		$this->db = $db;
	}
	public function set($data) {
		$result = false;
		if(!empty($data['id'])) {
			$this->db->where ("id", $data['id']);
			$result = $this->db->getOne ($this->tableName, array('id', 'orderItemId', 'time'));
		}

		if($result == false) {
			$data['time'] = $this->db->now();
			$this->db->insert ($this->tableName, $data);
		}else{
			$this->db->where ("id", $data['id']);
			$this->db->update ($this->tableName, $data);
		}
	}
	public function getAll() {
		$result = $this->db->get ($this->tableName, null, array('id', 'orderItemId', 'time'));
		return $result;
		
	}
	public function get($id) {
		$this->db->where ("id", $id);
		$this->db->orderBy("id","asc");
		$result = $this->db->getOne ($this->tableName, array('id', 'orderItemId', 'time'));
		return $result;
	}
	public function delete($id) {
		$this->db->where ("id", $id);
		$result = $this->db->delete($this->tableName);

	}
}
