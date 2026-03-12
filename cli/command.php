<?
$command = false;
do{
	if($command) {
		$fp = stream_socket_client("unix:///tmp/base.sock", $errno, $errstr, 30);
		if ($fp) {
			fwrite($fp, $command.PHP_EOL);
		}
		$row = fgets($fp);
		echo 'ответ получен: '.$row, PHP_EOL;
		fclose($fp);
 	}

	$command = readline('command: ');
	$command = trim($command);
} while ($command != 'stop command');
