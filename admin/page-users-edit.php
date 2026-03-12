<?php

$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;

$result = array();
$result['save'] = $db->where('id', $id)->getOne('users');
$result['save']['reports'] = json_decode($result['save']['reports'], true);

$arError = array();

if ( ! empty($_POST['save'])) {
	$result['save']['telegram'] = trim($_POST['telegram'], '@');
	$result['save']['reports']  = $_POST['reports'];

	if (empty($result['save']['telegram'])) {
		$arError[] = 'Не заполнено имя пользователя Telegram';
    } elseif ($db->where('telegram', $result['save']['telegram'])->where('id', $id, '!=')->has('users')) {
		$arError[] = 'Пользователь с таким именем Telegram уже существует';
    }
    if (count($result['save']['reports']) == 0) {
        $arError[] = 'Необходимо выбрать когда отправлять уведомления';
    }
	if (count($arError) == 0) {
        $result['save']['reports'] = json_encode($_POST['reports']);

        $db->where('id', $id);
        $db->update('users', $result['save']);

		ob_clean();
		header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=users');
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
                <label>Имя пользователя Telegram</label>
                <input type="text" value="<?= htmlspecialchars($result['save']['telegram']) ?>" name='telegram' class="form-control">
                <small class="help-block">*без использования @</small>
            </div>
            <br>
            <div class="form-group">
                <label>Отправлять уведомления</label>
                <select multiple name="reports[]" size="7" class="form-control">
                    <option value="1"<?= in_array(1, $result['save']['reports']) ? ' selected' : '' ?>>Пн</option>
                    <option value="2"<?= in_array(2, $result['save']['reports']) ? ' selected' : '' ?>>Вт</option>
                    <option value="3"<?= in_array(3, $result['save']['reports']) ? ' selected' : '' ?>>Ср</option>
                    <option value="4"<?= in_array(4, $result['save']['reports']) ? ' selected' : '' ?>>Чт</option>
                    <option value="5"<?= in_array(5, $result['save']['reports']) ? ' selected' : '' ?>>Пт</option>
                    <option value="6"<?= in_array(6, $result['save']['reports']) ? ' selected' : '' ?>>Сб</option>
                    <option value="7"<?= in_array(7, $result['save']['reports']) ? ' selected' : '' ?>>Вс</option>
                </select>
            </div>
            <div class="btn-toolbar list-toolbar">
                <button class="btn btn-primary" name='save' value='y'><i class="fa fa-save"></i> Сохранить</button>
            </div>
        </form>
    </div>
</div>