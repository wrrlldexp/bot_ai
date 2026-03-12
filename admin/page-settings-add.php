<?php

$arError = array();

if ( ! empty($_POST['save'])) {
	$name   = $_POST['name'];
	$apiKey = $_POST['apiKey'];
	$secretKey = $_POST['secretKey'];

	if (empty($name))
		$arError[] = 'Не заполнено название аккаунта';
	if (empty($apiKey))
		$arError[] = 'Не заполнен API key';
	if (empty($secretKey))
		$arError[] = 'Не заполнен Secret key';
	if (count($arError) == 0) {
		$objSetting = new moneyBot\Setting;
		$objSetting->set(array(
			'name'   => $name,
			'apiKey' => $apiKey,
			'secretKey' => $secretKey,
		));

		ob_clean();
		header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=settings');
		exit;
	}
}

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
                <input type="text" name='name' class="form-control">
            </div>
            <div class="form-group">
                <label>API key</label>
                <input type="text" name='apiKey' class="form-control">
            </div>
            <div class="form-group">
                <label>Secret key</label>
                <input type="text" name='secretKey' class="form-control">
            </div>
            <div class="btn-toolbar list-toolbar">
                <button class="btn btn-primary" name='save' value='y'><i class="fa fa-save"></i> Сохранить</button>
            </div>
        </form>
    </div>
</div>