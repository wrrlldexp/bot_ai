<?
// необходимо заполнить и сохранить как config.php

define('DB_HOST', 'localhost');
define('DB_USER', 'user');
define('DB_PASS', 'pass');
define('DB_BASE', 'moneybot');

// кол-во процессов запрашивающих курс
define('COUNT_PROCESS_TIKERS', 4);
// кол-во процессов воркеров
define('COUNT_PROCESS_WORKERS', 4);

// отладка бота, со своим сервером testServer
// define('TEST_BOT', true); 