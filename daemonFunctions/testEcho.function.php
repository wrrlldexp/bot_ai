<?
function testEcho($data) {
	if(array_key_exists('msg', $data)) {
		echo $data['msg'], PHP_EOL;
	}else{
		echo 'no data msg', PHP_EOL;
	}
}