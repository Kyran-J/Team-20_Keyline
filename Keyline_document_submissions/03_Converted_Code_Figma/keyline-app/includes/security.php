<?php
/**
 * security.php
 * ------------------------------------------------------------------
 * Small security helpers used on every page:
 *
 *   start_secure_session()   start a PHP session with safe cookie settings
 *   send_security_headers()  tell the browser to block common attacks
 *   e()                      make text safe to print inside HTML (stops XSS)
 *   csrf_field() / verify_csrf()   protect every form from CSRF
 *   set_flash() / get_flash()      one-off messages such as "Staff added"
 *   redirect()               send the browser to another page
 */

declare(strict_types=1);

// ---------------------------------------------------------------
// Sessions
// ---------------------------------------------------------------

/**
 * Start the session with safer settings than PHP's defaults.
 * A session is how the server remembers who is signed in between pages.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    // Reject session IDs that the server did not create itself.
    ini_set('session.use_strict_mode', '1');
    // Only ever keep the session ID in a cookie, never in the URL.
    ini_set('session.use_only_cookies', '1');

    session_name('keyline_session');
    session_set_cookie_params([
        'lifetime' => 0,          // cookie is deleted when the browser closes
        'path'     => '/',
        'secure'   => $isHttps,   // only sent over HTTPS when the site uses HTTPS
        'httponly' => true,       // JavaScript cannot read the cookie
        'samesite' => 'Lax',      // other websites cannot send it with their forms
    ]);

    session_start();
}

// ---------------------------------------------------------------
// Browser security headers
// ---------------------------------------------------------------

function send_security_headers(): void
{
    // Content Security Policy: only run scripts and styles from our own
    // site (plus Google Fonts). Blocks most injected scripts.
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self'; "
        . "style-src 'self' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data:; "
        . "form-action 'self'; "
        . "base-uri 'self'; "
        . "frame-ancestors 'none'"
    );
    header('X-Frame-Options: DENY');                 // no embedding in other sites (clickjacking)
    header('X-Content-Type-Options: nosniff');       // do not guess file types
    header('Referrer-Policy: same-origin');          // do not leak our URLs to other sites
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

// ---------------------------------------------------------------
// Output escaping
// ---------------------------------------------------------------

/**
 * Escape text before printing it in HTML.
 * Use it for EVERYTHING that came from a user or the database:
 *
 *     <p>Hello <?= e($user['full_name']) ?></p>
 */
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------------
// CSRF protection
// A CSRF attack tricks a signed-in user's browser into submitting one
// of our forms from another website. Every form carries a secret token
// that only our pages know, and every POST checks it.
// ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Print this inside every <form method="post">.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Call this at the start of every POST handler.
 * Stops the request if the token is missing or wrong.
 */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';

    // hash_equals compares in constant time, so the token cannot be
    // guessed one character at a time by measuring response times.
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Your form expired or was not sent from Keyline. Go back, refresh the page and try again.');
    }
}

// ---------------------------------------------------------------
// Flash messages (shown once on the next page, then removed)
// ---------------------------------------------------------------

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

// ---------------------------------------------------------------
// Small helpers
// ---------------------------------------------------------------

/**
 * Send the browser to another page and stop running this one.
 * Only pass our own page names here (for example 'dashboard.php').
 */
function redirect(string $page): never
{
    header('Location: ' . $page);
    exit;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * The visitor's IP address, used for the sign-in log.
 * Note: behind a proxy or load balancer this is the proxy's address.
 */
function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}
