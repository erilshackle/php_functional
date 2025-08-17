<?php
/**
 * functions/api.php
 * Funções utilitárias para APIs JSON
 */
function api_response(int $status, array $data = []): void
{
    json_response($data, $status);
}

function api_requests(?string $key = null, $default = null)
{
    return request($key, $default);
}

function api_call(string $url, array $data = [], string $method = 'GET', array $headers = []): array
{
    $ch = curl_init();

    $opts = [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], $headers),
        CURLOPT_TIMEOUT        => 30
    ];

    if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'])) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($data);
    }

    curl_setopt_array($ch, $opts);

    $body   = curl_exec($ch);
    $error  = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    return [
        'status' => $status,
        'body'   => json_decode($body, true) ?? $body,
        'error'  => $error
    ];
}

function api_success($data = []): void
{
    api_response(200, [
        'success' => true,
        'data'    => $data
    ]);
}

function api_error(string $message, int $status = 400, array $extra = []): void
{
    api_response($status, array_merge([
        'success' => false,
        'error'   => $message
    ], $extra));
}

function api_abort(string $message = 'Abort', int $status = 400): void
{
    api_error($message, $status);
}
