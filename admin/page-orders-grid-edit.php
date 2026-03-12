<?php

$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;

$result = array();
$result['save'] = $db->where('id', $id)->getOne('gridOrders');

if (empty($result['save'])) {
    exit('Такая сетка не найдена');
}

function getPostFloat($key)
{
	if ( ! empty($_POST[$key])) {
		$value = trim($_POST[$key]);
		$value = str_replace(',', '.', $value);
		$value = (float)$value;
	} else {
		$value = '';
	}

	return $value;
}

$arError = array();

if ( ! empty($_POST['save'])) {
    $result['save']['targetNetAsset'] = getPostFloat('targetNetAsset');
    
    if ($result['save']['targetNetAsset'] > 0) {
        $apiStatistic = $db->where('apiId', $result['save']['settingId'])->orderBy('time', 'desc')->getOne('apiStatistics');
        if ($apiStatistic['netAsset'] >= $result['save']['targetNetAsset']) {
            $arError[] = 'Цель по балансу не может быть меньшей или равной текущему балансу';
        }
    }
	if (count($arError) == 0) {
        $db->where('id', $id);
        $db->update('gridOrders', $result['save']);

		ob_clean();
		header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=orders-grid-show&id='. $id);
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
                <label>Цель по балансу</label>
                <div class="input-group">
                    <input type="text" value="<?= htmlspecialchars($result['save']['targetNetAsset']) ?>" name='targetNetAsset' class="form-control">
                    <div class="input-group-addon"><small>CNY</small></div>
                </div>
                <small class="help-block">*баланс на аккаунте при достижении которого нужно остановить сетку</small>
            </div>
            <div class="btn-toolbar list-toolbar">
                <button class="btn btn-primary" name='save' value='y'><i class="fa fa-save"></i> Сохранить</button>
            </div>
        </form>
    </div>
</div>