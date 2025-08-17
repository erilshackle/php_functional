<?php

/**
 * functions/security.php
 * Funções para tokens, CSRF e URLs seguras
 */


function token_encode(array $data, string $secret = APP_KEY_DEFAULT): string
{
    $payload = json_encode($data);
    $hash = hash_hmac('sha256', $payload, $secret);
    return base64_encode($payload . '::' . $hash);
}

function token_decode(string $token, string $secret = APP_KEY_DEFAULT): array|false
{
    $decoded = base64_decode($token, true);
    if (!$decoded) {
        return false;
    }

    [$payload, $hash] = explode('::', $decoded, 2);
    if (hash_hmac('sha256', $payload, $secret) !== $hash) {
        return false;
    }

    return json_decode($payload, true);
}

function csrf_token_generate(): string
{
    session_start_if_needed();
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_token(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token_generate() . '">';
}

function csrf_token_validate(string $token): bool
{
    session_start_if_needed();
    return isset($_SESSION['_csrf_token']) && hash_equals($_SESSION['_csrf_token'], $token);
}


/**
 * Gera token curto para URL com dados arbitrários.
 *
 * @param array $data Dados que serão incluídos no token
 * @param int   $ttl  Tempo de expiração em segundos
 * @return string     Token compacto URL-safe
 */
function url_token_generate(array $d, int $ttl = 3600): string
{
    $d['exp'] = $ttl >= 0 ? time() + $ttl : 1;
    $p = gzcompress(json_encode($d, JSON_UNESCAPED_SLASHES), 6);
    $s = getenv('APP_KEY') ?: APP_KEY_DEFAULT;
    $h = substr(hash_hmac('sha256', $p, $s, true), 0, 8);
    return rtrim(strtr(base64_encode($h . $p), '+/', '-_'), '=');
}

/**
 * Verifica token curto gerado por url_token_generate()
 *
 * @param string $token Token codificado
 * @return array|false  Dados originais se válido, false se inválido/expirado
 */
function url_token_verify(string $t): array|false
{
    $s = getenv('APP_KEY') ?: APP_KEY_DEFAULT;
    $r = base64_decode(strtr($t, '-_', '+/'), true);
    if (!$r || strlen($r) <= 8) return false;
    $h = substr($r, 0, 8);
    $p = substr($r, 8);
    if (!hash_equals($h, substr(hash_hmac('sha256', $p, $s, true), 0, 8))) return false;
    $d = @json_decode(gzuncompress($p), true);
    return $d && isset($d['exp']) && ($d['exp'] >= time() || $d['exp'] === -1) ? $d : false;
}



function ensure_csrf_token(): void {
    if (!isset($_COOKIE['csrf'])) {
        $token = bin2hex(random_bytes(32));
        setcookie('csrf', $token, [
            'expires'=>time()+86400*7,
            'path'=>'/',
            'secure'=>isset($_SERVER['HTTPS']),
            'httponly'=>false,           // precisa ser lido pelo JS
            'samesite'=>'Lax',           // Lax/Strict conforme UX
        ]);
    }
}

function require_csrf_on_state_changing(): void {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['POST','PUT','PATCH','DELETE'], true)) return;

    $cookie = $_COOKIE['csrf'] ?? '';
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$cookie || !$header || !hash_equals($cookie, $header)) {
        http_response_code(403);
        echo json_encode(['error'=>'CSRF validation failed']);
        exit;
    }
}
