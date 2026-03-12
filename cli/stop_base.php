<?
include __DIR__.'/../autoload.php';
sendSocketNew(array(
	'subscriber' => 'base',
	'data' => array(
		'command' => 'stop',
	),
	'reply' => false,
));
