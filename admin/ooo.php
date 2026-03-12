<?php
header('Content-type: text/html; charset=utf-8');
echo '<pre>'. str_replace('TRY BUY', 'TRY BUY ', file_get_contents(__DIR__.'/../log/transactions.'. intval($_GET['id']) .'.log')) .'</pre>';