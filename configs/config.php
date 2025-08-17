<?php

return [
    'app' => [
        'name' => env('APP_NAME', 'MeuApp'),
        'env' => env('APP_ENV', 'production'),
        'debug' => env('APP_DEBUG', false),
        'timezone' => env('APP_TIMEZONE', 'America/Sao_Paulo'),
        'url' => env('APP_URL', 'http://localhost'),
        'version' => '1.0.0',
    ],
    'database' => [
        'driver' => env('DB_DRIVER', 'mysql'),
        'host' => env('DB_HOST', 'localhost'),
        'port' => env('DB_PORT', 3306),
        'database' => env('DB_DATABASE'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'options' => [
            PDO::ATTR_PERSISTENT => true,
        ],
    ],
    'auth' => [
        'jwt_secret' => env('JWT_SECRET', 'supersegredo'),
        'jwt_algo' => 'HS256',
        'session_lifetime' => 3600,
        'password_cost' => 12,
        'remember_me_expire' => 604800, // 7 dias
        'session' => [
            
        ]
    ],
    'mail' => [
        'driver' => 'smtp',
        'host' => env('MAIL_HOST', 'smtp.example.com'),
        'port' => env('MAIL_PORT', 587),
        'username' => env('MAIL_USERNAME'),
        'password' => env('MAIL_PASSWORD'),
        'encryption' => 'tls',
        'from_address' => 'no-reply@meusite.com',
        'from_name' => 'MeuApp',
        'templates_path' => __DIR__ . '/../resources/views/emails',
        'queue' => true,
        'default_reply_to' => 'contato@meusite.com',
    ],
    'storage' => [
        'uploads_dir' => env('UPLOADS_DIR', DIR_STORAGE . '/uploads'),
        'max_upload_size' => 10485760, // 10MB
        'allowed_file_types' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'docx'],
        'tmp_dir' => sys_get_temp_dir(),
    ],
    'cache' => [
        'driver' => 'file',
        'path' => DIR_STORAGE . '/cache',
        'ttl' => 3600,
    ],
    'logs' => [
        'level' => 'debug',
        'file' => DIR_STORAGE . '/logs/app.log',
        'max_file_size' => 5 * 1024 * 1024,
    ],
    'api' => [
        'rate_limit' => 60,
        'api_key' => env('API_KEY'),
        'version' => 'v1',
    ],
    'security' => [
        'cors_origins' => ['https://meusite.com'],
        'content_security_policy' => "default-src 'self'",
        'x_frame_options' => 'DENY',
        'password_min_length' => 8,
        'max_login_attempts' => 5,
    ],
    'i18n' => [
        'default_locale' => 'pt_BR',
        'fallback_locale' => 'en',
        'supported_locales' => ['pt_BR', 'en', 'es'],
    ],
    'features' => [
        'maintenance_mode' => false,
        'debug_toolbar' => env('APP_DEBUG', false),
    ],
];
