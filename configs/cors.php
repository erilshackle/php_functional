<?php
/**
 * Configuração de CORS centralizada
 */
return [

    // Ativa o CORS ou não
    'enabled' => false,

    // Origens permitidas (use "*" para todas, ou lista)
    'allowed_origins' => [
        'https://example.com',
        'https://app.example.com',
        // '*'   // cuidado com wildcard em produção
    ],

    // Métodos HTTP aceitos
    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],

    // Cabeçalhos aceitos
    'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With'],

    // Cabeçalhos expostos ao cliente
    'exposed_headers' => ['Content-Length', 'X-Kuma-Revision'],

    // Tempo de cache do preflight (em segundos)
    'max_age' => 86400,

    // Se aceita envio de cookies/credenciais
    'supports_credentials' => true,
];
