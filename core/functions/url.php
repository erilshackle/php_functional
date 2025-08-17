<?php

/**
 * functions/url.php
 * Helpers para geração de URLs
 */

$uri_base = '/';

function url(string $to = null): string
{
    global $uri_base;

    $scheme = $_SERVER['REQUEST_SCHEME'] ?? 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $base = rtrim($scheme . '://' . $host . $uri_base, '/');
    if ($to) {
        return $base . '/' . ltrim($to, '/');
    }
    return $base;
}

function url_base(): string
{
    return url();
}

function url_assets(): string
{
    return url('assets');
}

function url_uploads(): string
{
    return url('uploads');
}


function home(): string
{
    return url('/');
}


function url_token(string $url): string
{
    $token = url_token_generate(['url' => $url]);
    return $url . (str_contains($url, '?') ? '&' : '?') . 'token=' . urlencode($token);
}

function url_token_validate(string $token): bool
{
    $data = url_token_verify($token);
    return isset($data['url']);
}

function safe_url($url){

}
