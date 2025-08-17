<?php

$baseUrl = 'http://' . $_SERVER['SERVER_NAME'];

// require_once(dirname(__FILE__) . "/vendor/autoload.php");
require_once(dirname(__FILE__) . "/core/init.php");

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Fuso horário
date_default_timezone_set(env('APP_TIMEZONE', 'UTC'));

// Locale
setlocale(LC_ALL, env('APP_LOCALE', 'pt_PT.UTF-8'));
setlocale(LC_TIME, 'pt_BR', 'pt_BR.utf-8', 'pt_BR.utf-8', 'portuguese');

// Encoding
mb_internal_encoding('UTF-8');
mb_http_output('UTF-8');

// Erros
if (env('APP_DEBUG')) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
}

// Outras ini
ini_set('max_execution_time', env('MAX_EXECUTION_TIME', '30'));
ini_set('memory_limit', '128M');
