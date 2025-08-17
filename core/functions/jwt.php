<?php

/**
 * Gera um token JWT
 */
function jwt_encode(array $payload, int $exp_seconds = 3600): string
{
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $payload['iat'] = time();
    $payload['exp'] = time() + $exp_seconds;

    $base64UrlHeader = rtrim(strtr(base64_encode(json_encode($header)), '+/', '-_'), '=');
    $base64UrlPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    $signature = hash_hmac('sha256', "$base64UrlHeader.$base64UrlPayload", jwt_secret(), true);
    $base64UrlSignature = rtrim(strtr(base64_encode($signature),  '+/', '-_'), '=');

    return "$base64UrlHeader.$base64UrlPayload.$base64UrlSignature";
}

/**
 * Decodifica e valida um token JWT
 */
function jwt_decode(string $jwt): array|false
{
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return false;

    [$header64, $payload64, $sig64] = $parts;

    $signature = base64_decode(strtr($sig64, '-_', '+/'));
    $validSig  = hash_hmac('sha256', "$header64.$payload64", jwt_secret(), true);
    if (!hash_equals($signature, $validSig)) return false;
    $payload = json_decode(base64_decode(strtr($payload64, '-_', '+/')), true);
    if (!$payload || ($payload['exp'] ?? 0) < time()) return false;
    return $payload;
}

/**
 * Verifica rapidamente se token é válido
 */
function jwt_validate(string $jwt): bool
{
    return jwt_decode($jwt) !== false;
}

/**
 * Retorna dados do usuário (payload)
 */
function jwt_user(string $jwt): array|null
{
    return jwt_decode($jwt) ?: null;
}

/**
 * Gera novo token a partir de um payload existente (refresh)
 */
function jwt_refresh(string $jwt, int $exp_seconds = 3600): string|false
{
    $payload = jwt_decode($jwt);
    if (!$payload) return false;

    // remove exp e iat antigos
    unset($payload['exp'], $payload['iat']);
    return jwt_encode($payload, $exp_seconds);
}


/**
 * uses the defined JWT_TOKEN or APP_KEY in .env as secret to jew encode and decoding.  
 */
function jwt_secret()
{
    return env('JWT_TOKEN', env('APP_KEY', APP_KEY_DEFAULT));
}
