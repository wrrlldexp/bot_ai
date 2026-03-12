<?
namespace moneyBot;

class Sheduler {
	private $tasks = array();
	private $tasksNoActive = array();
	private $time = false;
	private $arActiveGrid = array();


	public function setTime($arTime) {
		// если время удаленного сервера меньше того что пришло прошлый раз значит или время у них сменили, что маловероятно
		// или данные старые, что более вероятно
		if($arTime['remoteTime'] < $this->time['remoteTime']) {
			return false;
		}
		// проверим - если курс тот же самый, то и сортировать не надо
		if(
			$arTime['buy'] == $this->time['buy']
			&& $arTime['sell'] == $this->time['sell']
		) {
			return false;
		}

		$this->time = $arTime;
		sendSocketNew(array('subscriber' => 'logger', 'data' => array('msg' => 'new course '.json_encode($arTime))));

		$tasksNoActive = array();
		// 5 временная константа чтобы взять тех кто повыше и ниже, пока так закрою дыру
		foreach($this->tasksNoActive as $task) {
			if(
				(($task['pay'] + 4 > $arTime['sell']) && $task['course'] == 'buy')
				|| (($task['sell'] - 4 < $arTime['buy']) && $task['course'] == 'sell')
				|| ($task['course'] == 'wait'/*  && $task['locked'] == 0 */)
			){
				$this->tasks[] = $task;
			}else{
				$tasksNoActive[] = $task;
			}
		}
		$this->tasksNoActive = $tasksNoActive;

		$this->sortTask($arTime);
		return true;
	}
	public function setTask($arTask) {
		$this->tasks[] = $arTask;
	}
	public function setResultTask($arTask) {
		$this->tasksNoActive[] = $arTask;
	}
	public function sortTask() {
		global $time;
		$time = $this->time;

		$tasks = $this->tasks;
		if(count($tasks) > 0) {
			usort($tasks, function($a, $b){
				global $time;
				
				$diffA = ($a['pay'] > $time['sell'])
					? $a['pay']-$time['sell']
					: $time['buy']-$a['sell'];

				$diffB = ($b['pay'] > $time['sell'])
					? $b['pay']-$time['sell']
					: $time['buy']-$b['sell'];

				if ($diffA == $diffB) {
					return 0;
				}
				return ($diffA > $diffB) ? 1 : -1;
			});
		}
		$this->tasks = $tasks;
	}
	public function getTask() {
		if(count($this->tasks) > 0) {
			$task = array_shift($this->tasks);
			// if(!in_array($task['gridOrderId'], $this->arActiveGrid)) {
			// 	$task['course'] = 'remove';

			// }
			
			return $task;
		}else{
			return false;

		}
	}
	public function updateActiveGrid($gridId, $active) {
		if($active == true) {
			if(!array_key_exists($gridId, $this->arActiveGrid)) {
				$this->arActiveGrid[$gridId] = null;
			}
		}else{
			if(array_key_exists($gridId, $this->arActiveGrid)) {
				unset($this->arActiveGrid[$gridId]);
			}
			foreach ($this->tasks as $key => $task) {
				if($task['gridOrderId'] == $gridId) {
					$this->tasks[$key]['course'] = 'remove';
				}
			}
			foreach($this->tasksNoActive as $key => $task) {
				if($task['gridOrderId'] == $gridId) {
					$this->tasksNoActive[$key]['course'] = 'remove';
					$this->tasks[] = $this->tasksNoActive[$key];
					unset($this->tasksNoActive[$key]);
				}
			}
			
		}
	}
}
