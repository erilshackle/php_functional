<?php

/**
 * Retorna o conteudo de uma chave do cache, se existir e nao expirou.
 * Por favor, valide os dados retornados antes de retornar.
 * @param string $key identificador unico do cache
 * @param callable(): array|mixed $callback  a funcao executada que deve retornar o valor cacheado 
 * @param int $ttl time to live em segundos - tempo de expiracao do cache 
 * @return mixed caso o cache for null, false, vazio ou nao exista retorna o valor da funcao callback e não armazena no cache.
 */
function cache(string $key, callable $callback, ?int $ttl = null): mixed
{
    $cacheFile = DIR_CACHE . '/' . md5($key) . '.json';
    $ttl ??= env("CACHE_TIME", 300);

    if (!is_dir(DIR_CACHE)) {
        mkdir(DIR_CACHE, 0777, true);
    }

    $cacheOutTime = env('CACHE_TIME', 1) <= 0;
    $cacheControl = isset($_SERVER['HTTP_CACHE_CONTROL']) && stripos($_SERVER['HTTP_CACHE_CONTROL'], 'no-cache') !== false;
    $httpPragma = isset($_SERVER['HTTP_PRAGMA']) && stripos($_SERVER['HTTP_PRAGMA'], 'no-cache') !== false;
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $cacheDisabled = $cacheControl || $httpPragma || $cacheOutTime || !in_array($method, ['GET', 'HEAD']);

    if (!$cacheDisabled && file_exists($cacheFile) && (filemtime($cacheFile) + $ttl > time())) {
        return json_decode(file_get_contents($cacheFile), true);
    }

    $data = $callback();

    $cachable = !empty($data) and $data !== null and $data !== false;


    if ($cachable) {
        file_put_contents($cacheFile, json_encode($data));
    } else {
        error_log("Cache failed [$key]: " . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    return $data;
}

function cache_this_page(int $seconds = 3600): void
{
    if ($seconds <= 0) {
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        return;
    }

    $content = ob_get_contents() ?: '';  // pega conteúdo do buffer ou string vazia
    $etag = '"' . md5($content) . '"';

    $lastModified = gmdate('D, d M Y H:i:s', time()) . ' GMT';

    header("Cache-Control: public, max-age=$seconds");
    header("Expires: " . gmdate('D, d M Y H:i:s', time() + $seconds) . " GMT");
    header("ETag: $etag");
    header("Last-Modified: $lastModified");

    if (
        (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) ||
        (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && trim($_SERVER['HTTP_IF_MODIFIED_SINCE']) === $lastModified)
    ) {
        header('HTTP/1.1 304 Not Modified');

        if (ob_get_length() !== false) {
            ob_end_clean();  // limpa buffer somente se existe
        }

        exit;
    }
}