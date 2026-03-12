<?php

$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;

$db->where('settingId', $id)->delete('settingUsers');
$db->where('id', $id)->delete('setting');

ob_clean();
header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=settings');
exit;