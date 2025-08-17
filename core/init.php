<?php

// base
define('BASE_DIR', dirname(__FILE__, 2));
define('BASE_URL', getenv('APP_URL') ?? $_ENV['APP_URL'] ?? '/');
define('APP_KEY_DEFAULT', 'base64:' . base64_encode(hash('sha256', realpath(BASE_DIR), true)));

//dirs
define('DIR_APP', BASE_DIR . '/app');
define('DIR_CONFIGS', BASE_DIR . '/configs');
define('DIR_CORE', BASE_DIR . '/core');
define('DIR_LAYOUTS', BASE_DIR . '/layouts');
define('DIR_STORAGE', BASE_DIR . '/storage');
define('DIR_UPLOADS', realpath(DIR_STORAGE . '/uploads'));
define('DIR_PRIVATE', realpath(DIR_STORAGE . '/private'));
define('DIR_LOGS', DIR_STORAGE . '/logs');
define('DIR_CACHE', DIR_STORAGE . '/cache');
define('DIR_WEB', BASE_DIR . '/web');


// helpers
function env(string $key, $default = null)
{
    return $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?: $default;
}

function config(string $key, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $file = DIR_CONFIGS . '/config.php';
        if (!file_exists($file)) throw new Exception("Arquivo config.php não encontrado.");
        $cfg = include $file;
        if (!is_array($cfg)) throw new Exception("config.php deve retornar array.");
    }
    if ($key === '') return $cfg;
    foreach (explode('.', $key) as $k) {
        if (!is_array($cfg) || !array_key_exists($k, $cfg)) return $default;
        $cfg = $cfg[$k];
    }
    return $cfg;
}


function loadcfg($file) {}

function site(string $key, $default = null) {}


// Globals
const url = BASE_URL . '/';
const url_assets = url . 'assets/';
const url_uploads = url . 'uploads/';

define('REQUEST_METHOD_POST', $_SERVER['REQUEST_METHOD'] === 'POST');
define('REQUEST_METHOD_GET', $_SERVER['REQUEST_METHOD'] === 'GET');

require_once __DIR__ . '/autoload.php';
require_once __DIR__ . '/security.php';

function app_secret_key()
{
    return env('APP_KEY');
}
