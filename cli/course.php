<?
include __DIR__ .'/../autoload.php';

$arConfig = array(
	'pidFile'        => __DIR__ .'/../pid/course.pid',
	'logSystemError' => '/dev/null',
	'logOut'         => '/dev/null',
	'logError'       => '/dev/null',
);

runDaemon($arConfig);

while (true) {
    // получаем текущий курс биржи
    $course = botMoney\get('btc');
    
    usleep(1000);
    
    $db->insert('course', array(
        'time' => time(),
        'buy'  => $course['buy'],
        'sell' => $course['sell'],
    ));
    
	sleep(1);
}
