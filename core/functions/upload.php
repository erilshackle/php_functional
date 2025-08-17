<?php

/**
 * Faz o upload de um arquivo (público ou privado).
 *
 * @param array       $file       Arquivo de $_FILES['...']
 * @param string      $subdir     Subpasta (ex: "images" ou "private@docs")
 * @param array|null  $extensions Extensões permitidas (opcional)
 * @param int|null    $maxSizeKB  Tamanho máximo em KB (opcional)
 * @param array       $mimeTypes  Tipos MIME permitidos (opcional)
 * @return array ['error'=>string|null, 'name'=>?, 'path'=>?, 'url'=>?, 'size'=>?, 'mime'=>?]
 */
function upload_file(
    array $file,
    string $subdir,
    ?array $extensions = null,
    ?int $maxSizeKB = null,
    array $mimeTypes = []
): array {
    // valida primeiro
    $validation = upload_validation($file, $extensions, $maxSizeKB * 1024, $mimeTypes);
    if ($validation['error']) {
        return $validation;
    }

    $config = Config::load('uploads')['public'] ?? null;
    $root = $config['dir'] ?? DIR_UPLOADS;

    // cria subpasta (opcional: organiza por ano+mês)
    $subdir = trim($subdir, '/');
    $subdir .= '/' . date('ym'); // mantém arquivos organizados por mês
    $dir = rtrim($root, '/') . '/' . $subdir;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    // gera nome seguro e único
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $path = $dir . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        return ['error' => 'Erro ao salvar o arquivo.'];
    }

    return [
        'error' => null,
        'name'  => $name,
        'original'  => $file['name'],
        'path'  => $path,
        'url'   => ($config['url'] ?? '/uploads/') . $subdir . '/' . $name,
        'size'  => $file['size'],
        'mime'  => mime_content_type($path)
    ];
}


/**
 * Faz o upload de um arquivo (público ou privado).
 *
 * @param array       $file       Arquivo de $_FILES['...']
 * @param string      $subdir     Subpasta (ex: "images" ou "private@docs")
 * @param array|null  $extensions Extensões permitidas (opcional)
 * @param int|null    $maxSizeKB  Tamanho máximo em KB (opcional)
 * @param array       $mimeTypes  Tipos MIME permitidos (opcional)
 * @return array ['error'=>string|null, 'name'=>?, 'path'=>?, 'url'=>?, 'size'=>?, 'mime'=>?]
 */
function upload_file_private(
    array $file,
    string $subdir,
    ?array $extensions = null,
    ?int $maxSizeKB = null,
    array $mimeTypes = []
): array {
    // valida primeiro
    $validation = upload_validation($file, $extensions, $maxSizeKB * 1024, $mimeTypes);
    if ($validation['error']) {
        return $validation;
    }

    $config = Config::load('uploads')['private'] ?? null;
    $root = $config['dir'] ?? DIR_STORAGE . '/private';

    // cria subpasta (opcional: organiza por ano+mês)
    $subdir = trim($subdir, '/');
    $subdir .= '/' . date('ym'); // mantém arquivos organizados por mês
    $dir = rtrim($root, '/') . '/' . $subdir;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    // gera nome seguro e único
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $path = $dir . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        return ['error' => 'Erro ao salvar o arquivo.'];
    }

    return [
        'error' => null,
        'name'  => $name,
        'original'  => $file['name'],
        'path'  => $path,
        'url'   => null,
        'size'  => $file['size'],
        'mime'  => mime_content_type($path)
    ];
}

/**
 * Valida um arquivo enviado via formulário.
 *
 * @param array       $file       $_FILES['...']
 * @param array|null  $extensions Extensões permitidas
 * @param int|null    $maxSize  Tamanho máximo em bytes
 * @param array       $mimeTypes  Tipos MIME permitidos (opcional)
 * @return array ['error'=>string|null]
 */
function upload_validation(array &$file, ?array $extensions = null, ?int $maxSize = null, array $mimeTypes = []): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Erro ao enviar o arquivo.'];
    }

    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['error' => 'Arquivo inválido ou não enviado corretamente.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $size = $file['size'];

    $extensions ??= Config::load('uploads')['extensions'] ?? [];
    if ($extensions && !in_array($ext, $extensions)) {
        return ['error' => "Extensão não permitida: .$ext"];
    }

    if ($mimeTypes && !in_array($mime, $mimeTypes)) {
        return ['error' => "Tipo MIME não permitido: $mime"];
    }

    $maxSize ??= Config::load('uploads')['max_size'] ?? 0; // em bytes
    if ($maxSize && $size > $maxSize) {
        if ($maxSize < 1024) {
            $max = $maxSize . ' B';
        } elseif ($maxSize < 1024 * 1024) {
            $max = round($maxSize / 1024, 2) . ' KB';
        } else {
            $max = round($maxSize / 1024 / 1024, 2) . ' MB';
        }
        return ['error' => "Arquivo excede o tamanho máximo de {$max}."];
    }


    return ['error' => null];
}


/**
 * Retorna o caminho absoluto completo de um arquivo enviado.
 *
 * @param bool $isPrivate visibilidade do path.
 * @param string $file Caminho relativo salvo no banco (sem DIR_UPLOADS).
 * @return string|null Caminho absoluto completo, ou null se inválido.
 */
function uploaded_path(string $file, bool $private = false)
{
    $file = ltrim($file, '/');
    $visibility = $private ? 'private' : 'public';
    $file = str_replace("$visibility/", '', $file); // !important
    $dir = Config::load('uploads')[$visibility]['dir'] ?? null;
    return $dir ? $dir . '/' . $file : null;
}


/**
 * Gera uma URL pública ou protegida com token para acesso ao arquivo.
 *
 * @param string $file Caminho relativo do arquivo.
 * @param bool $privateToken Se true, gera token de acesso temporário.
 * @param int $exp Tempo de expiração do token privado em segundos (default: 3600s).
 * @return string|null URL gerada ou null se inválida.
 */
function uploaded_url(string $file, bool $privateToken = false): ?string
{
    $file = ltrim($file, '/');
    $private = $privateToken || str_starts_with($file, 'private/');

    $config = Config::load('uploads')[$private ? 'private' : 'public'];

    if ($private) {
        $file = preg_replace('/^private\//', '', $file); // remove prefixo
        $token = uploaded_file_token($file);

        $delimiter = str_contains($config['url'], '?') ? '&' : '?';
        return $config['url'] . rawurlencode($file) . $delimiter . "token=$token";
    }

    $basename = preg_replace('/^public\//', '', $file); // remove prefixo
    return $config['url'] . rawurlencode($basename);
}


// security 


/**
 * Cria ou valida Token para arquivo... 
 * @param string $f arquivo
 * @param mixed $t token, se passado irá validar o arquivo baseado no token
 * @return bool|string retorna o TOKEN ou Verdadeiro/false em caso de validação do token
 */
function uploaded_file_token(string $f, ?string $t = null): string|bool
{
    $f = ltrim($f, '/');
    $s = getenv('APP_KEY') ?: APP_KEY_DEFAULT;
    $ttl = Config::load('uploads')['token_duration'] ?? 3600;
    $exp = floor(time() / $ttl) * $ttl + $ttl;
    if ($t === null) { // generate
        $d = $f . '|' . $exp;
        $h = substr(hash_hmac('sha256', $d, $s, true), 0, 16);
        return rtrim(strtr(base64_encode($h . $d), '+/', '-_'), '=');
    }
    $b = base64_decode(strtr($t, '-_', '+/'), true);
    if (!$b || strlen($b) < 16) return false;
    $h = substr($b, 0, 16);
    $d = substr($b, 16);
    if (!hash_equals($h, substr(hash_hmac('sha256', $d, $s, true), 0, 16))) return false;
    [$file, $exp] = explode('|', $d) + [null, 0];
    return $file === $f && time() <= (int)$exp;
}


// utils


/**
 * Retorna a URL final de um avatar.
 * Se a imagem não existir, retorna o fallback padrão configurado.
 *
 * @param string $imagePath Caminho relativo ou URL completa da imagem.
 * @return string URL final do avatar.
 */
function avatar(string $imagePath): string
{
    if (preg_match('/^https?:\/\//', $imagePath)) {
        return $imagePath;
    }

    $full = uploaded_path($imagePath, false);
    if (!empty($imagePath) && file_exists($full)) {
        return uploaded_url($imagePath);
    }

    return site('avatar_default') ?: '/assets/img/default_avatar.png';
}
