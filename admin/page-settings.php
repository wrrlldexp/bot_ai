<?php

$settings = $db->get('setting');

for ($i = 0; $i < count($settings); $i++) {
    $settingUserIds = array();
    foreach ($db->where('settingId', $settings[$i]['id'])->get('settingUsers') as $settingUser) {
        $settingUserIds[] = $settingUser['userId'];
        $settingUsers[$settingUser['userId']] = $settingUser;
    }
    $settings[$i]['user'] = array();
    if (count($settingUserIds)) {
        foreach ($db->where('id', $settingUserIds, 'in')->get('users') as $user) {
            $settings[$i]['user'][] = $user + $settingUsers[$user['id']];
        }
    }
}

?>
<div class="btn-toolbar list-toolbar">
    <a href="./?page=settings-add">
		<button class="btn btn-primary"><i class="fa fa-plus"></i> Новый аккаунт</button>
	</a>
  <div class="btn-group">
  </div>
</div>
<table class="table">
  <thead>
    <tr>
      <th>#</th>
      <th>Название</th>
      <th>API key</th>
      <th>Secret key</th>
      <th>Пользователи</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach($settings as $setting) {?>
        <tr>
            <td><?= $setting['id'] ?></td>
            <td><a href="./?page=settings-show&id=<?= $setting['id'] ?>"><?= $setting['name'] ?></a></td>
            <td><?= $setting['apiKey'] ?></td>
            <td><?= $setting['secretKey'] ?></td>
            <td><?= join(', ', array_map(function($x) { return '@'. $x['telegram'] .' ('. $x['percent'] .'%)'; }, $setting['user'])) ?></td>
            <td>
                <div class="btn-group btn-group-xs pull-right">
                    <a class="btn btn-default" rel="tooltip" data-original-title="Добавить пользователя" href="./?page=settings-user-add&id=<?= $setting['id'] ?>"><i class="fa fa-user-plus"></i></a>
                    <a class="btn btn-default" rel="tooltip" data-original-title="Редактировать биржевой аккаунт" href="./?page=settings-edit&id=<?= $setting['id'] ?>"><i class="fa fa-pencil"></i></a>
                    <a class="btn btn-default" rel="tooltip" data-original-title="Разделить баланс на аккаунте" href="./?page=settings-split&id=<?= $setting['id'] ?>" onclick="return confirm('Вы уверены что хотите разделить баланс?')"><i class="fa fa-money"></i></a>
                    <a class="btn btn-default" rel="tooltip" data-original-title="Удалить биржевой аккаунт" href="./?page=settings-delete&id=<?= $setting['id'] ?>" onclick="return confirm('Вы уверены что хотите удалить?')"><i class="fa fa-trash-o text-danger"></i></a>
                </div>
            </td>
        </tr>
    <?php } ?>
  </tbody>
</table>