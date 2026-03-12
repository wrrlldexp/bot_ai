<?

$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;

if ($id == 0) {
	ob_clean();
	header('Location: http://'.$_SERVER['SERVER_NAME'].'/admin/?page=settings');
	exit;
}

if(!empty($_POST['save'])) {
	$name   = $_POST['name'];
	$apiKey = $_POST['apiKey'];
	$secretKey = $_POST['secretKey'];

	if(empty($name))
		$arError[] = 'Не заполнено название аккаунта';
	if(empty($apiKey))
		$arError[] = 'Не заполнен API key';
	if(empty($secretKey))
		$arError[] = 'Не заполнен Secret key';
		
	if(count($arError) == 0) {
		$db->where('id', $id);
		$db->update('setting', array(
			'name'   => $name,
			'apiKey' => $apiKey,
			'secretKey' => $secretKey,
		));

		ob_clean();
		header('Location: http://'.$_SERVER['SERVER_NAME'].'/admin/?page=settings-show&id='. $id);
		exit;
	}
}



$db->where('id', $id);
$arSetting = $db->getOne('setting');

?>
<?php if (count($arError) > 0) { ?>
<p class="text-danger">
    <strong>Ошибки:</strong>
    <br><?= implode('<br>', $arError); ?>
</p><hr>
<?php } ?>
<div class="row">
  <div class="col-md-4">
	<form id="tab" method='post' action="">
	<div class="form-group">
		<label>Название аккаунта</label>
		<input type="text" value="<?=htmlspecialchars($arSetting['name'])?>" name='name' class="form-control">
	</div>
	<div class="form-group">
		<label>API key</label>
		<input type="text" value="<?=htmlspecialchars($arSetting['apiKey'])?>" name='apiKey' class="form-control">
	</div>
	<div class="form-group">
		<label>Secret key</label>
		<input type="text" value="<?=htmlspecialchars($arSetting['secretKey'])?>" name='secretKey' class="form-control">
	</div>

	<div class="btn-toolbar list-toolbar">
	  <button class="btn btn-primary" name='save' value='y'><i class="fa fa-save"></i> Сохранить</button>
	</div>
    </form>

  </div>
</div>
