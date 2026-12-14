<?php
/**
 * logout.php
 * ------------------------------------------------------------------
 * Signs the user out. It only accepts POST requests with a valid CSRF
 * token (the "Sign out" button in the top bar sends one). Otherwise
 * another website could sign people out with a simple link or image.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Use the Sign out button to sign out.');
}

verify_csrf();

logout_user();

// Start a fresh, empty session just to carry the goodbye message.
start_secure_session();
set_flash('success', 'You have been signed out.');

redirect('login.php');
