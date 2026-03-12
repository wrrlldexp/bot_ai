<?php

$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;

$result = array();
$result['save'] = array(
	'userId'    => 0,
    'settingId' => $id,
	'percent'   => 0,
);

$arError = array();

if ( ! empty($_POST['save'])) {
	$result['save']['userId']  = intval($_POST['userId']);
	$result['save']['percent'] = floatval($_POST['percent']);
	$result['save']['admin']   = intval($_POST['admin']);

	if (empty($result['save']['userId']) || $result['save']['userId'] == 0) {
		$arError[] = 'Не выбран пользователь';
    }

	if (empty($result['save']['percent']) || $result['save']['percent'] == 0) {
		$arError[] = 'Не заполнена доля капитала';
    } elseif ($result['save']['percent'] > 100) {
		$arError[] = 'Неверно заполнена доля капитала';
    }

	if (count($arError) == 0) {
		$userId = $db->insert('settingUsers', $result['save']);
        
        

		ob_clean();
		header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=settings-show&id='. $id);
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
                <label>Пользователь</label>
                <select name="userId" class="form-control">
                <option value="0">Выберите пользователя</option>
                <?php foreach ($db->get('users') as $user) { ?>
                    <option value="<?= $user['id'] ?>"<?= $result['save']['userId'] == $user['id'] ? ' selected' : '' ?>>@<?= $user['telegram'] ?></option>
                <?php } ?>
                </select>
            </div>
            <div class="form-group">
                <label>Доля капитала</label>
                <div class="input-group">
                    <input type="text" value="<?= htmlspecialchars($result['save']['percent']) ?>" name='percent' class="form-control">
                    <div class="input-group-addon"><small>%</small></div>
                </div>
            </div>
            <div class="checkbox">
                <label><input type="checkbox" value="1" name="admin"<?= $result['save']['admin'] == 1 ? ' checked' : '' ?>> Администратор</label>
            </div>
            <div class="btn-toolbar list-toolbar">
                <button class="btn btn-primary" name='save' value='y'><i class="fa fa-save"></i> Сохранить</button>
            </div>
        </form>
    </div>
</div>