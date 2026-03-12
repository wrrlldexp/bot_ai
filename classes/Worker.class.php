<?
namespace moneyBot;

class Worker {
	private $db;
	private $tableName;

	public function __construct() {
		global $db;
		$this->db = $db;
		$this->tableName = 'worker';
	}

	public function init($workerId) {
		$data = Array (
			"id" => $workerId,
			"status" => "wait",
		);
		$this->db->insert ($this->tableName, $data);

		return true;
	}
	public function remove($worker) {
		$this->db->where('id', $worker);
		$this->db->delete($this->tableName);
		return true;
	}

	public function setTask($workerId, $functionName, $data) {
		$arTableData = array(
			'functionName' => $functionName,
			'params' => json_encode($data),
			'status' => 'run',
		);

		$this->db->where ('id', $workerId);
		return $this->db->update($this->tableName, $arTableData);
	}
	public function getTask($workerId) {
		$this->db->where ("id", $workerId);
		$result = $this->db->getOne ($this->tableName, array('functionName', 'params'));

		$return = array();
		$return['functionName'] = (empty($result['functionName']))
			? false
			: $result['functionName'];
		$return['data'] = (empty($result['params'])) 
			? false
			: json_decode($result['params'], true);
		return $return;
	}
	public function getStatus($workerId) {
		$this->db->where ("id", $workerId);
		$result = $this->db->getOne($this->tableName, 'status');
		return $result['status'];
	}
	public function endTask($workerId) {
		$arTableData = array(
			'status' => 'wait',
			'functionName' => false,
			'params' => false,
		);

		$this->db->where ('id', $workerId);
		return $this->db->update($this->tableName, $arTableData);
	}
}