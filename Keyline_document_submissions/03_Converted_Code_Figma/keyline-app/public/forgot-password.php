<?php
/**
 * forgot-password.php  (Figma: 14 Forgot password)
 * ------------------------------------------------------------------
 * PLACEHOLDER. Resetting a password needs Keyline to send emails,
 * which is not built yet. This page is here so the "Forgot password?"
 * link works and is honest about it.
 *
 * How to build it properly (see README, "Next steps"):
 *   1. Make a password_resets table: user_id, token_hash, expires_at, used_at.
 *   2. When someone submits their email, create a random token with
 *      bin2hex(random_bytes(32)), store only its hash, and email the link.
 *   3. Always show the SAME message, whether or not the email has an
 *      account, so this page cannot be used to find out who is registered.
 *   4. The link works once and expires after 30 minutes.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

page_start_auth('Reset your password');
?>

<div class="form-heading">
    <h1>Reset your password</h1>
    <p class="muted">Password reset emails are not built yet. This is planned for a later sprint.</p>
</div>

<div class="alert alert-info" role="status">
    For now, ask another admin in your organisation to help, or contact the Keyline team.
</div>

<hr class="divider">

<p class="switch"><a class="link" href="login.php">Back to sign in</a></p>

<?php page_end_auth(); ?>
