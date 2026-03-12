<?
include '../autoload.php';

$arPages = array(
  'index',
  'users',
  'users-add',
  'users-edit',
  'users-delete',
  'settings',
  'settings-show',
  'settings-add',
  'settings-edit',
  'settings-split',
  'settings-delete',
  'settings-user-add',
  'settings-user-edit',
  'settings-user-delete',
  'orders-grid-list',
  'orders-grid-show',
  'orders-grid-add',
  'orders-grid-edit',
  'cli',
  'config',
);
$defaultPage = 'index';

$page = (!empty($_GET['page'])) ? trim($_GET['page']) : $defaultPage;
if(!in_array($page, $arPages)) $page = $defaultPage;

include 'header.php';
include 'page-'.$page.'.php';
include 'footer.php';

