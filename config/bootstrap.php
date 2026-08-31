<?php

declare(strict_types=1);

/**
 * Application Bootstrap
 *
 * This file initializes the shared application environment.
 *
 * Every public/admin/API entry point should load this file before using
 * application services.
 *
 * Responsibilities:
 * - Load Composer's autoloader.
 * - Load environment variables from .env.
 * - Configure PHP error reporting based on APP_DEBUG.
 *
 * Database connections and application business logic do NOT belong here.
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';


// -----------------------------------------------------------------------------
// Environment configuration
// -----------------------------------------------------------------------------

$dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();


// -----------------------------------------------------------------------------
// Application timezone
//
// Restaurant schedules and reservations must always be interpreted in the
// restaurant's local timezone rather than the server's default timezone.
// -----------------------------------------------------------------------------

date_default_timezone_set(
    $_ENV['APP_TIMEZONE'] ?? 'Europe/Athens'
);

// -----------------------------------------------------------------------------
// Session configuration
//
// Admin authentication relies on PHP sessions.
//
// Cookies are configured defensively:
// - httponly prevents JavaScript access.
// - samesite=Lax provides practical CSRF protection at cookie level.
// - secure is enabled automatically when HTTPS is used.
// -----------------------------------------------------------------------------

if (session_status() !== PHP_SESSION_ACTIVE) {

    $sessionName = $_ENV['SESSION_NAME'] ?? 'homepizza_admin';

    session_name($sessionName);

    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);

    session_start();
}


// -----------------------------------------------------------------------------
// Error reporting
//
// Development:
// Show PHP errors so problems can be diagnosed immediately.
//
// Production:
// Errors must never be exposed to restaurant customers or admin users.
// Production errors will later be written to application logs instead.
// -----------------------------------------------------------------------------

$appDebug = filter_var(
    $_ENV['APP_DEBUG'] ?? false,
    FILTER_VALIDATE_BOOLEAN
);

if ($appDebug) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}