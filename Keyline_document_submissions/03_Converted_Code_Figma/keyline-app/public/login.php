<?php
/**
 * login.php  (Figma: 01 Login)
 * ------------------------------------------------------------------
 * GET  shows the sign-in form.
 * POST checks the email and password and, if they are right, signs
 *      the user in and sends them to the dashboard.
 *
 * The hard work happens in attempt_login() in includes/auth.php.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

redirect_if_logged_in();

$email = '';
$error = null;

if (is_post()) {
    verify_csrf();

    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        $result = attempt_login($email, $password);

        if ($result['ok']) {
            log_user_in($result['user']);
            redirect('dashboard.php');
        }

        $error = $result['error'];
    }
}

page_start_auth('Sign in');
?>

<div class="form-heading">
    <h1>Sign in</h1>
    <p class="muted">Welcome back. Sign in to see how your organisation is doing.</p>
</div>

<?php flash_message(); ?>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="login.php" class="stack" data-submit-once>
    <?= csrf_field() ?>

    <?php text_field('email', 'Work email', $email, null, 'email', [
        'autocomplete' => 'username',
        'required'     => true,
        'autofocus'    => $email === '',
    ]); ?>

    <?php password_field('password', 'Password', null, [
        'autocomplete' => 'current-password',
        'required'     => true,
        'autofocus'    => $email !== '',
    ]); ?>

    <div class="form-row form-row-end">
        <a class="link" href="forgot-password.php">Forgot password?</a>
    </div>

    <button type="submit" class="btn btn-primary btn-block" data-loading-text="Signing in…">Sign in</button>
</form>

<p class="note"><?= icon('lock') ?>Accounts lock for <?= LOCKOUT_MINUTES ?> minutes after <?= MAX_LOGIN_ATTEMPTS ?> failed sign-ins.</p>

<hr class="divider">

<p class="switch">New to Keyline? <a class="link" href="register.php">Create an account</a></p>

<?php page_end_auth(); ?>
