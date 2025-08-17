<?php
/**
 * functions/api.php
 * Funções utilitárias para APIs JSON com segurança
 */

// === CONFIGS ===
const API_RATE_LIMIT = 100;     // Máx requests
const API_RATE_WINDOW = 60;     // Em segundos (ex: 100 por 60s)

// === RATE LIMIT ===
function api_rate_limit(): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key = "api_rate_" . md5($ip);

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 1, 'start' => time()];
    } else {
        $entry = &$_SESSION[$key];
        $elapsed = time() - $entry['start'];

        if ($elapsed <= API_RATE_WINDOW) {
            if ($entry['count'] >= API_RATE_LIMIT) {
                api_abort("Muitas requisições. Tente novamente em alguns segundos.", 429);
            }
            $entry['count']++;
        } else {
            $entry = ['count' => 1, 'start' => time()];
        }
    }
}

// === CORS ===
function api_cors(array $allowedOrigins = []): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
    if (!empty($allowedOrigins) && !in_array($origin, $allowedOrigins)) {
        api_abort("Origem não permitida", 403);
    }

    header("Access-Control-Allow-Origin: " . ($allowedOrigins ? $origin : '*'));
    header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Access-Control-Allow-Credentials: true");

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// === HEADERS DE SEGURANÇA ===
function api_security_headers(): void
{
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: no-referrer-when-downgrade");
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none';");
}

// === RESPONSE HELPERS ===
function api_response(int $status, array $data = []): void
{
    api_security_headers();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_requests(?string $key = null, $default = null)
{
    $input = json_decode(file_get_contents("php://input"), true) ?? [];
    $data = array_merge($_GET, $_POST, $input);
    return $key ? ($data[$key] ?? $default) : $data;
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

function api_abort(string $message = 'Aborted', int $status = 400): void
{
    api_error($message, $status);
    die;
}
