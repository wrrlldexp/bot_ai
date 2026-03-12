<?php

$accountId = isset($_GET['accountId']) ? abs(intval($_GET['accountId'])) : 0;
$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;

$result = array();
$result['save'] = $db->where('userId', $id)->where('settingId', $accountId)->getOne('settingUsers');

$arError = array();

if ( ! empty($_POST['save'])) {
	$result['save']['percent'] = floatval($_POST['percent']);
	$result['save']['admin']   = intval($_POST['admin']);

	if (empty($result['save']['percent']) || $result['save']['percent'] == 0) {
		$arError[] = 'Не заполнена доля капитала';
    } elseif ($result['save']['percent'] > 100) {
		$arError[] = 'Неверно заполнена доля капитала';
    }

	if (count($arError) == 0) {
        $db->where('userId', $id)->where('settingId', $accountId);
		$db->update('settingUsers', $result['save']);
        
		ob_clean();
        header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=settings-show&id='. $accountId);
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