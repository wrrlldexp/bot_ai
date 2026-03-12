<?
$course = rand(998, 1002);

$courseBuy = $course-0.05;
$courseSell = $course+0.05;

$arResult = array(
	'time' => time(),
	'ticker' => array(
		'buy' => $courseBuy,
		'sell' => $courseSell,
	)
);
sleep(1);
echo json_encode($arResult);