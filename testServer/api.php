<?
$return = array();
switch ($_POST['method']) {
	case 'cancel_order':
		$return['result'] = 'success';
		$out = $_POST['method'].' : '.$_POST['id'].PHP_EOL;
		break;
	case 'buy':
	case 'sell':
		$return['result'] = 'success';
		$return['id'] = '724792369';
		$out = $_POST['method'].' : '.$_POST['price'].PHP_EOL;
		break;
	case 'order_info':
		$return['id'] = 724792369;
		$return['type'] = 1;
		$return['order_price'] = 1.00;
		$return['order_amount'] = 0.0100;
		$return['processed_price'] = 0.00;
		$return['processed_amount'] = 0.0000;
		$return['vot'] = 0.00;
		$return['fee'] = 0.00;
		$return['total'] = 0.00;
		$return['status'] = 2;
		$out = $_POST['method'].' : '.$_POST['id'].PHP_EOL;
		break;
	default:
		# code...
		break;
}

file_put_contents('out.txt', $out, FILE_APPEND);

// $return = array(
//     'result' => 'success',
//     'id' => '724792369',
// );
// usleep(10000);
sleep(1);
echo json_encode($return);

// file_put_contents('log.txt', print_r($_POST, true));