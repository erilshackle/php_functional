<?php


require_once __DIR__ . '/init.php';

# load enviroment variables .env
(function () {
    $env = getenv('APP_ENV') ?: 'production';
    $baseEnv = $dir ?? dirname(__FILE__, 2) . '/.env';
    $file = $baseEnv . ($env !== 'production' ? '.' . $env : '');
    if (!file_exists($file)) {
        error_log('Arquivo de configuração .env não encontrado: ' . $file);
        throw new Exception("Arquivo de configuração .env `$env` não encontrado.");
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        [$name, $value] = explode('=', $line, 2) + [null, null];
        if ($name === null) continue;
        $name = trim($name);
        $value = trim($value ?? '', " \"'");
        $value = preg_replace_callback('/\$\{(\w+)\}/', fn($m) => $_ENV[$m[1]] ?? getenv($m[1]) ?: '', $value);
        putenv("$name=$value");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
})();

/**  
 * Autoload classes
 * */
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/classes/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// functions glob
foreach (['functions', 'helpers'] as $dir) {
    $dir = __DIR__ . '/' . $dir;
    foreach (glob($dir . '/*.php') as $file) {
        require_once $file;
    }
}


function debug($var = 'DEBUGING!', bool $log = false)
{
    echo '<h3 style="background:#ffb; font-family: monospace; color:#900; padding:15px; border:1px solid #900;">Debug</h3>';
    echo '<pre style="background-color: #ffff; padding: 15px;">';
    echo print_r($var, true);
    echo '</pre>';
    if ($log) {
        error_log(print_r($var, true));
    }
    exit;
}


set_exception_handler(function (Throwable $e) {
    //check production
    if (ini_get('display_errors')) {
        // background:#fee; color:#900; padding:15px; border:1px solid #900;
        echo "<pre style='background: #fee; padding: 1.2em; font-size: 12px; text-wrap: wrap'>";
        echo "Exception: " . get_class($e) . "\n\n";
        echo "Message: <strong style=' padding: 1em; font-size: 100%'>" . $e->getMessage() . "</strong>\n\n";
        echo "File:\n" . str_replace(BASE_DIR, '', $e->getFile()) . " (" . $e->getLine() . ")\n\n";
        echo "Trace:\n" . $e->getTraceAsString() . "</de>";
        echo "</pre>";
    } else {
        $GLOBALS['trhownException'] = $e;
    }
    exit; // para garantir que o script pare após o erro
});
