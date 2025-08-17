<?php

/**
 * functions/auth.php
 * Funções para autenticação e controle de sessão de usuário
 */

const SESSION_AUTH_KEY = 'auth_user';
define('SESSION_TIMEOUT', 3600 * 24 * 7); // 1 semana


/**
 * Authenticate a user to session
 * REQUIRES 'id' key with value in the $user array
 * @param mixed $user essentials user data to be saved, must contain ID.
 * @return bool
 */
function authenticate(array $user, bool $expires = false)
{
    session_start_if_needed();
    $config = Config::load('auth') ?? [];
    $id = $config['pk'] ?? 'id';
    $pw = $config['password'] ?? 'password_hash';
    if (empty($user[$id])) {
        return false;
    }
    unset($user[$pw]);
    $_SESSION[SESSION_AUTH_KEY] =  $user;
    if ($expires == true) {
        $_SESSION['last_activity'] = time(); // registra último acesso
    }
    session_regenerate_id(true);
    return true;
}



function auth_check(): bool
{
    session_start_if_needed();
    if (!isset($_SESSION[SESSION_AUTH_KEY])) {
        return false;
    }

    // Verifica se ultrapassou o tempo limite
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        auth_logout();
        return false;
    }

    // Atualiza último acesso
    $_SESSION['last_activity'] = time();
    return true;
}

function auth_login($login, $password): array|bool|null
{
    $config = Config::load('auth') ?? [];
    $table = $config['table'] ?? 'users';
    $id = $config['pk'] ?? 'id';
    $type = $config['role'] ?? 'role';
    $log = $config['login'] ?? 'email';
    $psw = $config['password'] ?? 'password';

    $user = db_query("SELECT * FROM `$table` WHERE $log = ? LIMIT 1", [$login])->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        if (password_verify($password, $user[$psw])) {
            authenticate([
                // apenas informações essenciais
                'id' => $user[$id],
                'login' => $user[$log],
                'role' => $user[$type] ?? '',
                'email' => $user['email'] ?? '',
            ]);
            session_regenerate_id(true); // para segurança
            return $_SESSION[SESSION_AUTH_KEY];
        }
        return false;
    }
    return null;
}

function auth_login_provider(string $provider, $token)
{
    $config = Config::load('auth') ?? [];
    $table = $config['table'] ?? 'users';
    $id = $config['pk'] ?? 'id';
    $type = $config['role'] ?? 'role';
    $services = $config['providers'] ?? throw new Exception('Auth config does not specify a provider');
    $provider = $services[$provider] ?? throw new Exception("Auth provider $provider was not set in config");

    $user = db_query("SELECT * FROM `$table` WHERE `$provider` = ? LIMIT 1", [$token])->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        authenticate([
            // apenas informações essenciais
            'id' => $user[$id],
            'login' => $user[$provider],
            'role' => $user[$type] ?? '',
            'email' => $user['email'] ?? '',
        ]);
        session_regenerate_id(true); // para segurança
        return $_SESSION[SESSION_AUTH_KEY];
    }
    return null;
}

function auth_logout(): void
{
    session_start_if_needed();
    unset($_SESSION[SESSION_AUTH_KEY]);
    session_destroy();
}

function auth_user(): ?array
{
    session_start_if_needed();
    return $_SESSION[SESSION_AUTH_KEY] ?? null;
}

function auth_user_id(): ?int
{
    $user = auth_user();
    return $user['id'] ?? null;
}

function auth_user_role(): ?string
{
    if ($user = auth_user()) {
        $role = $user['role'];
        if (empty($role)) {
            //! NOT TESTED
            $roleconfig = Config::load('auth')['role'];
            [$ref2, $ref1] = explode('@', $roleconfig, 2) + [null, null];
            [$table, $id] = explode('.', $ref1, 2) + ['user_roles', 'user_id'];
            $userrole = db_query("SELECT * FROM `$table` WHERE $id = ?", [auth_user_id()])->fetch();
            if ($ref2) {
                [$roles, $name] = explode('.', $ref1, 2) + ['roles', 'name'];
                $role = db_query("SELECT $name FROM `$roles` WHERE $name = ?", [$userrole['role_id'] ?? $userrole['id']])->fetch();
            } else {
                $role = $userrole['name'] ?? $userrole['role'] ?? null;
            }
            if ($role) $_SESSION[SESSION_AUTH_KEY]['role'] = $role;
        }
    }
    return null;
}


/**
 * Retorna as informações do usuário atual.
 * @param bool $fetch 
 * @return array|null Array com as informações do usuário se estiver logado,
 *                    null caso contrário.
 * propriedades:
 * id, nome, email, type, photo
 */
function auth_profile(): ?array
{
    static $authuser = null;
    if (auth_check() && ($authuser === null)) {
        $config = Config::load('auth');
        $table = $config['table'] ?? 'users';
        $profile = $config['profiles'][$_SESSION[SESSION_AUTH_KEY]['role']] ?? null;
        if (!$profile) {
            return auth_user();
        }
        $stmt = db()->prepare(
            "SELECT u.id as id, u.email as email, p.* 
            FROM `$table` u 
            LEFT JOIN `$profile` p ON p.user_id = u.id 
            WHERE u.id = ?"
        );
        $stmt->execute([auth_user_id()]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?? null;
    }
    return $authuser;
}



function unauth(bool $redirect = false, bool $abort = true): void
{
    if (!auth_check()) {
        if ($redirect) {
            redirect('/login');
        } elseif ($abort) {
            abort(403);
        }
    }
}

/**
 * Run $hadler if no authenticated 
 * @param callable $handler
 * @return void
 */
function auth_required(callable $unauthenticatedHandler)
{
    if (!auth_check()) {
        $unauthenticatedHandler();
        die;
    }
}

// JWT



/**
 * Salva um token valido no cookie do cliente.
 */
function authenticateToken(array $user, int $ttl = 3600): string
{
    if (empty($user['id'])) return '';
    $token = jwt_encode($user, $ttl);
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
    return $token;
}



/**
 * Gera um token JWT para o payload informado
 */
function auth_token_generate(array $user, int $ttl = 3600): string
{
    // Adiciona tempo de emissão e expiração
    $now = time();
    $user['iat'] = $now;
    $user['exp'] = $now + $ttl;

    return jwt_encode($user, env('APP_KEY'));
}

/**
 * Valida o token JWT e retorna o payload ou false
 */
function auth_token_validate(string $token): array|false
{
    $data = jwt_decode($token);

    if (!$data || !is_array($data)) {
        return false;
    }

    // Verifica expiração
    if (isset($data['exp']) && time() > $data['exp']) {
        return false;
    }

    return $data;
}

/**
 * Atualiza o token se ele estiver próximo de expirar
 */
function auth_token_refresh(string $token, int $ttl = 3600, int $leeway = 300): string|false
{
    $payload = auth_token_validate($token);

    if ($payload === false) {
        return false; // Token inválido
    }

    // Se o token expira em menos de $leeway segundos, cria um novo
    $timeLeft = $payload['exp'] - time();
    if ($timeLeft <= $leeway) {
        unset($payload['iat'], $payload['exp']); // Remove campos antigos
        return auth_token_generate($payload, $ttl);
    }

    // Ainda não precisa renovar
    return $token;
}


// url


function auth_url($url){
    $token = url_token_generate(['id' => auth_user_id()], -1);
}