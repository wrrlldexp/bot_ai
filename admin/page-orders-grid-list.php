<?php

$result = array();
$result['gridOrders'] = $db->orderBy('id')->orderBy('active')->get('gridOrders');
$result['settingSource'] = $db->get('setting');

$newSetting = array();
foreach ($result['settingSource'] as $arSetting) {
	$newSetting[$arSetting['id']] = $arSetting;
}

$result['settingSource'] = $newSetting;
unset($newSetting);

$strategies = array(
	1 => 'Простая',
	2 => 'Капитализация',
	3 => 'Реверс',
	4 => 'Реверс + Капитализация',
    5 => 'Адаптивная',
    6 => 'Адаптивная + Капитализация',
    7 => 'Адаптивная №2',
);

if ( ! empty($_GET['clean']) && $_GET['clean'] == 'yes') {
    foreach ($result['gridOrders'] as $gridOrder) {
        if ($gridOrder['active'] == 0) {
            $db->where('id', $gridOrder['id'])->delete('gridOrders');
            $db->where('gridOrderId', $gridOrder['id'])->delete('orderItems');
        }
    }

    ob_clean();
    header('Location: http://'.$_SERVER['SERVER_NAME'].'/admin/?page=orders-grid-list');
    exit;
}

?>
<div class="btn-toolbar list-toolbar">
    <a href="./?page=orders-grid-add"><button class="btn btn-primary"><i class="fa fa-plus"></i> Новая сетка</button></a>
    <a href="./?page=orders-grid-list&clean=yes" onclick="return confirm('Вы уверены что хотите удалить неактивные сетки?')"><button class="btn btn-danger"><i class="fa fa-trash-o"></i> Удалить все неактивные</button></a>
    <div class="btn-group"></div>
</div>
<table class="table">
    <thead>
        <tr>
            <th>#</th>
            <th></th>
            <th>Профиль</th>
            <th>Стратегия</th>
            <th>Мин-ая цена</th>
            <th>Макс-ая цена</th>
            <th>Размер шага</th>
            <th>Доход с одной сделки</th>
            <th>Размер лота</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($result['gridOrders'] as $arGridItem) { ?>
        <tr>
            <td><i class="fa <?= $arGridItem['active'] == '1' ? 'fa-play' : 'fa-stop';?>"></i></td>
            <td><a href="./?page=orders-grid-show&amp;id=<?= $arGridItem['id'] ?>">Сетка №<?=$arGridItem['id']?></a></td>
            <td><?= $result['settingSource'][$arGridItem['settingId']]['name'] ?></td>
            <td><?= $strategies[$arGridItem['strategy']] ?></td>
            <td><?= $arGridItem['min'] ?> <small class="text-muted">CNY</small></td>
            <td><?= $arGridItem['max'] ?> <small class="text-muted">CNY</small></td>
            <td><?= $arGridItem['step'] ?> <small class="text-muted">CNY</small></td>
            <td><?= $arGridItem['profit'] ?> <small class="text-muted">CNY</small></td>
            <td><?= rtrim(rtrim(sprintf('%.8f', $arGridItem['amount']), '0'), '.') ?> <small class="text-muted">BTC</small></td>
        </tr>
    <?php } ?>
    </tbody>
</table>
