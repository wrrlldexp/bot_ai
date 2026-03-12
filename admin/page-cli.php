<?
function getProcessStatus() {
	$pidsDir    = __DIR__.'/../pid/';
	$arPidFiles = scandir($pidsDir);
	
	exec('ps axu | grep php', $arOutput);
	
	$result = array();
	foreach($arOutput as $output) {
		$output = preg_replace('([ ]+)', ' ', $output);
		$output = explode(' ', $output);

		$processItem = array(
			'user' => $output[0],
			'pid' => $output[1],
			'cpu' => $output[2],
			'memVsz' => $output[4],
			'memRss' => $output[5],
			'time_start' => $output[8],
			'time_run' => $output[9],
			'command' => $output[12],
		);
		if(!empty($processItem['command']) and $processItem['command'] != 'ps') {
			$result[$processItem['pid']] = $processItem;
		}
	}
	unset($arOutput);
	return $result;
}
function getProcessStatusNew() {
	$pidDir = realpath(__DIR__.'/../pid/');
	$pidFiles = scandir($pidDir);
	
	$resultPidFiles = array();
	foreach($pidFiles as $pidFileName) {
		if(substr($pidFileName, -4) == '.pid') {
			$resultPidFiles[] = $pidFileName;
		}
	}
	unset($pidFiles);

	$allProcess = getProcessStatus();

	$returnProcess = array();
	$status        = 'run';
	foreach($resultPidFiles as $pidFileName) {
		$absPidFilePath = $pidDir.'/'.$pidFileName;
		$pid = file_get_contents($absPidFilePath);
		
		$process = array(
			'pid' => $pid,
			'name' => substr($pidFileName, 0, -4),
			'cliInfo' => false,
		);
		if(array_key_exists($pid, $allProcess)) {
			$process['status']  = true;
			$process['statusText']  = '<span class="alert alert-success"> Работает &nbsp;&nbsp;</span>';
			$process['cliInfo'] = $allProcess[$pid];
			unset($allProcess[$pid]);
		}else{
			$process['status']  = false;
			$process['statusText'] = '<span class="alert alert-error">Не найден</span>';
			$status = 'crash';
		}
		$returnProcess[] = $process;
	}
	if(count($returnProcess) == 0) {
		$status = 'stop';
	}else{
		usort($returnProcess, function ($a, $b) {
				if ($a['pid'] == $b['pid']) {
					return 0;
				}
				return ($a['pid'] < $b['pid']) ? -1 : 1;
			}
		);
	}
	if(count($allProcess) > 0) {
		$status = 'crash';
	}

	return array(
		'status' => $status,
		'process' => $returnProcess,
		'zombie' => $allProcess,
	);
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
	if(!empty($_POST['cli_action'])) {
		switch ($_POST['cli_action']) {
			case 'start':
				$cliCommand = 'php -f '.realpath(__DIR__.'/../cli/base.php');
				system($cliCommand);
				sleep(5);
				break;
			case 'stop':
				sendSocketNew(array(
					'subscriber' => 'base',
					'data' => array(
						'command' => 'stop',
					),
					'reply' => true,
				));
				sleep(5);
				break;
			case 'check':

				break;
			case 'kill':
				$returnProcess = getProcessStatusNew();
				$processPids = array_keys($returnProcess['zombie']);
				foreach($returnProcess['process'] as $itemProcess) {
					$processPids[] = $itemProcess['pid'];
					unlink('../pid/'.$itemProcess['name'].'.pid');
				}

				foreach($processPids as $pid) {
					posix_kill($pid, 3);
				}
				sleep(5);
				break;
		}
		ob_clean();
		header('Location: http://'.$_SERVER['SERVER_NAME'].'/admin/?page=cli');
		exit;
	}
}

$result = array(
	'botProcess' => 'crash', // run, stop, stopped, crash
	'showButtons' => array(
		'start' => false,
		'stop'  => false,
		'check' => false,
		'kill'  => false,
	),
	'showNotify' => array(
		'headNoProcess'     => false,
		'headNoPidFile'     => false,
		'footerButtonKill'  => false,
		'footerButtonCheck' => false,
	),
	'typeCrash' => array(
		'noProcess' => false,
		'noPidFile' => false,
	),
);


$returnProcess = getProcessStatusNew();
$result['botProcess']    = $returnProcess['status'];
$result['cliProcess']    = $returnProcess['process'];
$result['zombieProcess'] = $returnProcess['zombie'];

switch ($result['botProcess']) {
	case 'run':
		$result['showButtons']['stop'] = true;
		$result['showButtons']['kill'] = true;
		$result['showNotify']['footerButtonKill'] = true;
		break;
	case 'stop':
		$result['showButtons']['start'] = true;
		break;
	case 'stopped':
		$result['showButtons']['kill'] = true;
		$result['showNotify']['footerButtonKill'] = true;
		break;
	case 'crash':
		$result['showButtons']['kill'] = true;
		$result['showNotify']['footerButtonKill'] = true;
		// $result['showButtons']['check'] = true;
		// $result['showNotify']['footerButtonCheck'] = true;

		if($result['typeCrash']['noProcess']) {
			$result['showNotify']['headNoProcess'] = true;
		}
		if($result['typeCrash']['noPidFile']) {
			$result['showNotify']['headNoPidFile'] = true;
		}
		break;
}
?>

<div class="row">
	<div class="col-md-4">
		<b>Текущий статус:</b> &nbsp;&nbsp;
			<? switch ($result['botProcess']) {
				case 'run':
					// ?><i class='fa fa-play'></i> <i><b>Запущен</b></i><?
					break;
				case 'stop':
					// ?><i class='fa fa-stop'></i> <i><b>Остановлен</b></i><?
					break;
				case 'stopped':
					// ?><i class='fa fa-gears'></i> <i><b>Останавливается</b></i><?
					break;
				case 'crash':
					// ?><i class='fa fa-bomb'></i> <i><b>Сломан</b></i><?
					break;
			} ?>
	</div>
</div>

<?if($result['showNotify']['headNoProcess']) {?>
<div class="row">
  <div class="col-md-4">
	<div class="alert alert-warning">
	<strong>Суть поломки:</strong>
	Созданы pid файлы, но фактически процесса не существует.
	</div>
	</div>
</div>
<?}?>
<?if($result['showNotify']['headNoPidFile']) {?>
<div class="row">
  <div class="col-md-4">
	<div class="alert alert-warning">
	<strong>Суть поломки:</strong>
	Процессы существуют, но pid файлов к ним не обнаружено:
	</div>
	</div>
</div>
<?}?>

<?if(count($result['cliProcess']) > 0) {?>
<table class="table">
  <thead>
    <tr>
      <th>PID</th>
      <th>Название</th>
      <th>Статус</th>
      <th>CPU %</th>
      <th>Memory K</th>
      <th>Time start</th>
      <th>User time run</th>
    </tr>
  </thead>
  <tbody>
	<?foreach ($result['cliProcess'] as $itemProcess) {?>
      <tr>
        <td><?=$itemProcess['pid']?></td>
        <td><?=$itemProcess['name']?></td>
        <td><?=$itemProcess['statusText']?></td>
        <?if($itemProcess['cliInfo']){?>
        	<td><?=$itemProcess['cliInfo']['cpu']?></td>
        	<td><?=$itemProcess['cliInfo']['memRss']?></td>
        	<td><?=$itemProcess['cliInfo']['time_start']?></td>
        	<td><?=$itemProcess['cliInfo']['time_run']?></td>
        <?}else{?>
        	<td> - </td>
        	<td> - </td>
        	<td> - </td>
        	<td> - </td>
        	<td> - </td>
        <?}?>
      </tr>
	<?}?>

	<?if(count($result['zombieProcess']) > 0) {?>
	<tr><th colspan="7">Потерянные процессы</th></tr>
		<?foreach ($result['zombieProcess'] as $itemProcess) {
			$name = $itemProcess['command'];
			$name = str_replace(realpath(__DIR__.'/../cli/').'/', '', $name);
		?>
		<tr>
			<td><?=$itemProcess['pid']?></td>
			<td><?=$name?></td>
			<td><span class="alert alert-error">Не найден pid файл</span>'</td>
			<td><?=$itemProcess['cpu']?></td>
			<td><?=$itemProcess['memRss']?></td>
			<td><?=$itemProcess['time_start']?></td>
			<td><?=$itemProcess['time_run']?></td>
		</tr>
		<?}?>
	<?}?>

  </tbody>
</table>
<?}else{?>
<div class="row">
  <div class="col-md-4">
	<div class="alert alert-info">
		Бот не запущен
	</div>
	</div>
</div>
<?}?>

<div class="row">
	<div class="col-md-4">
		<form id="tab" method='post' action="">
			<div class="btn-toolbar list-toolbar">
				<?if($result['showButtons']['start']) {?>
				<button class="btn btn-primary" name='cli_action' value='start'><i class="fa fa-play"></i> Старт</button>
				<?}?>
				<?if($result['showButtons']['stop']) {?>
				<button class="btn btn-primary" name='cli_action' value='stop'><i class="fa fa-stop"></i> Стоп</button>
				<?}?>
				<?if($result['showButtons']['check']) {?>
				<button class="btn btn-primary" name='cli_action' value='check'><i class="fa fa-gears"></i> Исправить</button>
				<?}?>
				<?if($result['showButtons']['kill']) {?>
				<button class="btn btn-primary" name='cli_action' value='kill'><i class="fa fa-bomb"></i> Завершить принудительно</button>
				<?}?>
			</div>
		</form>
	</div>
</div>

<?if($result['showNotify']['footerButtonKill']) {?>
<div class="row">
  <div class="col-md-4">
	<div class="alert alert-warning">
		* Завершать принудительно следует лишь в случае если остановка началась, но не произошла в течении 10 сек, что может быть вызывано "зависанием" процесса <br /><br />
		* Так же если не найден процесс с названием base - кнопка Стоп не сработает, возможно только принудительно отключение
	</div>
	</div>
</div>
<?}?>
<?if($result['showNotify']['footerButtonCheck']) {?>
<div class="row">
  <div class="col-md-4">
	<div class="alert alert-warning">
		* Кнопка исправить в случае одного из сломанных процессов остановит работу всего бота, в случае "лишних" процессов убьет их. После исправления следует обратить внимание на работу бота, если появились странности - тогда лучше его перезапустить
	</div>
	</div>
</div>
<?}?>
