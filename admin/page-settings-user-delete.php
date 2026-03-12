<?php

$accountId = isset($_GET['accountId']) ? abs(intval($_GET['accountId'])) : 0;
$id = isset($_GET['id']) ? abs(intval($_GET['id'])) : 0;

$db->where('userId', $id)->where('settingId', $accountId)->delete('settingUsers');

ob_clean();
header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=settings-show&id='. $accountId);
exit;