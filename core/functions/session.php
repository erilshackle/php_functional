<?php

/**
 * functions/session.php
 * Funções para sessão, flash messages e valores antigos (PRG)
 */

function session_start_if_needed(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

/**
 ** 
 */
function flash(string $key, $value = null)
{
    session_start_if_needed();
    static $flashed = false;

    if ($flashed === false) {
        $flashed = true;
        $_SESSION['_flash'] = $_SESSION['_flash_next'] ?? [];
        unset($_SESSION['_flash_next']);
    }

    if ($value !== null) {
        $_SESSION['_flash_next'][$key] = $value;
        return;
    }

    $value = $_SESSION['_flash'][$key] ?? null;
    return $value ?? null;
}

/**
 * Summary of flash_message
 * @param null|string $message
 * @return null|string message on flash
 * } 
 */
function flash_message(?string $message = null): string|null
{
    if ($message === null) {
        return flash('message');
    }
    flash('message', $message);
    return null;
}

/**
 * Summary of flash_alert
 * @param null|string $message
 * @param string $type
 * @return void|array{
 * message: string, type: string, alertType: string
 * } 
 */
function flash_alert(?string $message = null, string $type = 'alert')
{
    if ($message === null) {
        return flash('alert');
    }

    flash('alert', ['type' => $type, 'message' => $message, 'class' => match ($type) {
        'error' => 'alert-danger',
        'success' => 'alert-success',
        'warning' => 'alert-warning',
        'info' => 'alert-info',
        default => "alert-$type",
    }]);

    if (in_array($type, ['info', 'error', 'succcess', 'warning']))
        flash($type, $message);
}


/**
 * Flashes a success type alert to the session
 * @see flash_alert() - to get back the flash()
 */
function flash_success(string $message): void
{
    flash_alert($message, 'success');
}

/**
 * Flashes an error type alert to the session
 * @see flash_alert() - to get back the flash()
 */
function flash_error(string $message, array $errors = []): void
{
    flash_alert($message, 'error');
    if (!empty($errors)) {
        flash('errors', $errors);
    }
}

/**
 * Flashes an info type alert to the session
 * @see flash_alert() - to get back the flash()
 */
function flash_info(string $message): void
{
    flash_alert($message, 'info');
}

/**
 * Flashes a warning type alert to the session
 * @see flash_alert() - to get back the flash()
 */
function flash_warning(string $message): void
{
    flash_alert($message, 'warning');
}


function remember_form_data()
{
    session_start_if_needed();
    $_SESSION['_old'] = array_merge($_GET, $_POST);
}


function old(string $key, $default = null)
{
    session_start_if_needed();
    static $olds = null;

    if ($olds === null) {
        $olds = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }

    return $olds[$key] ?? $default;
}
