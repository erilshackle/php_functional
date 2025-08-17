<?php

function jwt_auth($user, $ttl = 900)
{
    $token = jwt_sign($user, $ttl);
    setcookie(
        'auth_token',
        $token,
        [
            'expires' => time() + $ttl,
            'path' => '/',
            'secure' => true,     // true se estiver usando HTTPS
            'httponly' => true,   // impede acesso via JS
            'samesite' => 'Lax'   // ou 'Strict'
        ]
    );
}

function jwt_sign(array $payload, int $ttl = 900): string
{
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $iat = time();
    $exp = $iat + $ttl;
    $payload = array_merge($payload, ['iat' => $iat, 'exp' => $exp, 'jti' => bin2hex(random_bytes(8))]);
    $key = jwt_secret();

    $b64 = fn($x) => rtrim(strtr(base64_encode(json_encode($x)), '+/', '-_'), '=');
    $h = $b64($header);
    $p = $b64($payload);
    $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', "$h.$p", $key, true)), '+/', '-_'), '=');
    return "$h.$p.$sig";
}

function jwt_verify(string $jwt): array|false
{
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return false;
    [$h, $p, $s] = $parts;
    $key = jwt_secret();
    $valid = hash_equals(
        rtrim(strtr(base64_encode(hash_hmac('sha256', "$h.$p", $key, true)), '+/', '-_'), '='),
        $s
    );
    if (!$valid) return false;
    $payload = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
    if (!$payload || ($payload['exp'] ?? 0) < time()) return false;

    return $payload;
}

function jwt_refresh(string $jwt, int $exp_seconds = 3600): string|false
{
    $payload = jwt_verify($jwt);
    if (!$payload) return false;
    unset($payload['exp'], $payload['iat']);
    return jwt_sign($payload, $exp_seconds);
}

function auth_token_required(): array
{
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/i', $hdr, $m)) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    $payload = jwt_verify($m[1]);
    if (!$payload) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid token']);
        exit;
    }
    return $payload; // ex: ['sub'=>userId, 'role'=>'admin', ...]
}



/**
 * uses the defined JWT_TOKEN or APP_KEY in .env as secret to jew encode and decoding.  
 */
function jwt_secret()
{
    return env('JWT_TOKEN', env('APP_KEY', APP_KEY_DEFAULT));
}
