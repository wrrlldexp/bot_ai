<?php

$daysOfWeek = array('', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс');

$users = $db->get('users');

for ($i = 0; $i < count($users); $i++) {
    $settingUserIds = array();
    foreach ($db->where('userId', $users[$i]['id'])->get('settingUsers') as $settingUser) {
        $settingUserIds[] = $settingUser['settingId'];
        $settingUsers[$settingUser['settingId']] = $settingUser;
    }
    $users[$i]['setting'] = array();
    if (count($settingUserIds)) {
        foreach ($db->where('id', $settingUserIds, 'in')->get('setting') as $setting) {
            $users[$i]['setting'][] = $setting + $settingUsers[$setting['id']];
        }
    }
}

?>
<div class="btn-toolbar list-toolbar">
    <a href="./?page=users-add"><button class="btn btn-primary"><i class="fa fa-plus"></i> Новый пользователь</button></a>
</div>
<table class="table">
    <thead>
        <tr>
            <th>#</th>
            <th>Имя пользователя Telegram</th>
            <th>Telegram ID</th>
            <th>Уведомления</th>
            <th>Аккаунты</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $user) { ?>
        <tr>
            <td><?= $user['id'] ?></td>
            <td>@<?= $user['telegram'] ?></td>
            <td><?= $user['telegramId'] ?></td>
            <td><?= join(', ', array_map(function($x) use ($daysOfWeek) { return $daysOfWeek[$x]; }, json_decode($user['reports'], true))) ?></td>
            <td><?= join(', ', array_map(function($x) { return '<a href="./?page=settings-show&id='. $x['id'] .'">'. $x['name'] .'</a> ('. $x['percent'] .'%)'; }, $user['setting'])) ?></td>
            <td>
                <div class="btn-group btn-group-xs pull-right">
                    <a class="btn btn-default" href="./?page=users-edit&id=<?= $user['id'] ?>"><i class="fa fa-pencil"></i></a>
                    <a class="btn btn-default" href="./?page=users-delete&id=<?= $user['id'] ?>" onclick="return confirm('Вы уверены что хотите удалить?')"><i class="fa fa-trash-o text-danger"></i></a>
                </div>
            </td>
        </tr>
    <?php } ?>
    </tbody>
</table>