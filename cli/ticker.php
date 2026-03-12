<?
include __DIR__.'/../autoload.php';

$coinCode = $argv[1];
$counter  = $argv[2];

$arConfig = array(
	'logSystemError' => '/dev/null',
	'logOut'         => '/dev/null',
	'logError'       => '/dev/null',
	'pidFile'        => realpath(__DIR__.'/../pid').'/price.'.$coinCode.'.'.$counter.'.pid',
);

runDaemon($arConfig);

// только демон с counter 1 имеет право чистить цены
$isClear = ($counter == 1);
if($isClear) $i=0;

while(true) {
	\botMoney\run($coinCode);
	if($isClear) {
		if($i > 10) {
			$i=0;
			\botMoney\clear($coinCode);
		}else{
			$i++;
		}
	}
}