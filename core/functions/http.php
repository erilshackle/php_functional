<?php

/**
 * functions/https.php
 * Funções utilitárias para HTTP (request, response, redirect, cache, csrf)
 */

function response(string $content, int $status = 200, array $headers = []): void
{
    http_response_code($status);
    foreach ($headers as $key => $value) {
        header("$key: $value");
    }
    echo $content;
    exit;
}

function response_json($data, int $status = 200, array $headers = []): void
{
    $headers['Content-Type'] = 'application/json; charset=utf-8';
    response(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $status, $headers);
}


function abort(int $code, ?string $message = null, bool $json_request = false)
{
    http_response_code($code);

    $defaultMessages = [
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        406 => 'Not Acceptable',
        415 => 'Unsupported Media Type',
        422 => 'Unprocessable Entity',
        429 => 'Too Many Requests',
        500 => 'Internal Server Error',
    ];

    if ($json_request) {
        header('Content-Type: application/json');
        $response = json_encode([
            'success' => false,
            'error' => $message ?? ($defaultMessages[$code] ?? 'Error'),
            'code' => $code
        ], JSON_UNESCAPED_UNICODE);
    } else {
        $response = viewErrorPage($code, $message ?? ($defaultMessages[$code] ?? null));
    }
    echo $response;
    exit;
}

function request(?string $key = null, $default = null)
{
    static $data = null;

    if ($data === null) {
        $input = file_get_contents('php://input');
        $json  = json_decode($input, true);
        $data  = array_merge($_GET ?? [], $_POST ?? [], is_array($json) ? $json : []);
    }

    return $key === null ? $data : ($data[$key] ?? $default);
}

function request_method_post(?string $isset = null): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST' && (!$isset || isset($_POST[$isset]));
}

function request_method_get(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'GET';
}

function redirect(string $to, int $status = 302): void
{
    $url = str_starts_with($to, '/') ? BASE_URL . '/' : '';
    $url .= ltrim($to, '/');
    header("Location: $url", true, $status);
    exit;
}

function post_redirect_get(bool $remember_form_data = false): void
{
    if ($remember_form_data) {
        remember_form_data();
    }
    redirect($_SERVER['HTTP_REFERER'] ?? $_SERVER['PHP_SELF']);
}

function is_ajax(): bool
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function require_json(): array
{
    if (($_SERVER['CONTENT_TYPE'] ?? '') !== 'application/json') {
        http_response_code(415);
        echo json_encode(['error' => 'Unsupported Media Type']);
        exit;
    }
    $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($len > 1024 * 1024) { // 1MB
        http_response_code(413);
        echo json_encode(['error' => 'Payload Too Large']);
        exit;
    }
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (!is_array($json)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }
    return $json;
}


function http_cache(int $seconds = 3600): void
{
    header("Cache-Control: public, max-age={$seconds}");
    header("Expires: " . gmdate('D, d M Y H:i:s', time() + $seconds) . " GMT");
}


function security_headers(): void
{
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');                   // ou SAMEORIGIN para embed interno
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none';");
    header('Content-Type: application/json; charset=utf-8'); // para APIs JSON
}