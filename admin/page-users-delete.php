<?php

$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;
$db->where('userId', $id)->delete('settingUsers');
$db->where('id', $id)->delete('users');

ob_clean();
header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=users');
exit;