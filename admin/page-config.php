<?php

if ( ! empty($_POST['save'])) {
    $db->where('param', 'telegramToken')
        ->update('config', array('value' => $_POST['telegramToken']));
    $db->where('param', 'telegramHour')
        ->update('config', array('value' => $_POST['telegramHour']));
    $db->where('param', 'telegramProxy')
        ->update('config', array('value' => $_POST['telegramProxy']));

    ob_clean();
    header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=config');
    exit;
}

$config = array();
foreach ($db->get('config') as $conf) {
    $config[$conf['param']] = $conf['value'];
}

?>

<?php if (count($arError) > 0) { ?>
	Ошибки: <br>
	<?= implode('<br />', $arError); ?><hr>
<?php } ?>
<div class="row">
    <div class="col-md-4">
        <form method="post" action="">
            <fieldset>
                <legend style="border:0px;font-size:13px;">
                    <strong>Уведомления</strong>
                </legend>
                <div class="form-group">
                    <label>Telegram API Token</label>
                    <input type="text" value="<?= htmlspecialchars($config['telegramToken']) ?>" name="telegramToken" class="form-control">
                </div>
                <div class="row">
                    <div class="col-xs-4">
                        <div class="form-group">
                            <label>Время отправки</label>
                            <select name="telegramHour" class="form-control">
                            <?php for ($i = 0; $i <= 23; $i++) { ?>
                                <option value="<?= ($i < 10 ? '0'. $i : $i) ?>"<?= $config['telegramHour'] == $i ? ' selected' : '' ?>>
                                    с <?= ($i < 10 ? '0'. $i : $i) ?> по <?= (($i + 1) < 10 ? '0'. ($i + 1) : ($i + 1)) ?>
                                </option>
                            <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-8">
                        <div class="form-group">
                            <label>Адрес прокси</label>
                            <input type="text" value="<?= htmlspecialchars($config['telegramProxy']) ?>" name="telegramProxy" class="form-control">
                        </div>
                    </div>
                </div>
            </fieldset>
            <br>
            <div class="btn-toolbar list-toolbar">
                <button class="btn btn-primary" name="save" value="y"><i class="fa fa-save"></i> Сохранить</button>
            </div>
        </form>
    </div>
</div>
