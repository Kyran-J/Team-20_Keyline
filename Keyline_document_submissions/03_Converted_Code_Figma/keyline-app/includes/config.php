<?php
/**
 * config.php
 * ------------------------------------------------------------------
 * Every setting Keyline needs, kept in one place.
 *
 * Each setting is read from an "environment variable" first. That is
 * how Docker passes settings in (see docker-compose.yml). If the
 * variable is not set, the default on the right is used instead.
 *
 * The defaults match a fresh XAMPP install (user "root", no password),
 * so the app also runs on XAMPP without editing this file.
 */

declare(strict_types=1);

/**
 * Read an environment variable, or use a default if it is missing.
 */
function env(string $name, string $default): string
{
    $value = getenv($name);

    if ($value === false || $value === '') {
        return $default;
    }

    return $value;
}

// ---------------------------------------------------------------
// Database connection
// ---------------------------------------------------------------
define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'keyline'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

// ---------------------------------------------------------------
// App settings
// ---------------------------------------------------------------
define('APP_NAME', 'Keyline');

// APP_DEBUG=true shows full error messages on screen. Only use it on
// your own computer: real error messages can help an attacker.
define('APP_DEBUG', env('APP_DEBUG', 'false') === 'true');

date_default_timezone_set('Europe/London');

// ---------------------------------------------------------------
// Security settings
// These match the "Sign-in security" card in the Figma Settings
// screen, so the design and the code tell the same story.
// ---------------------------------------------------------------
define('MAX_LOGIN_ATTEMPTS', 5);        // failed sign-ins allowed...
define('LOCKOUT_MINUTES', 15);          // ...within this many minutes
define('SESSION_TIMEOUT_MINUTES', 30);  // sign out after this much inactivity
define('PASSWORD_MIN_LENGTH', 12);
define('PASSWORD_MAX_BYTES', 72);       // bcrypt only reads the first 72 bytes

// Show or hide PHP errors depending on APP_DEBUG.
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);
