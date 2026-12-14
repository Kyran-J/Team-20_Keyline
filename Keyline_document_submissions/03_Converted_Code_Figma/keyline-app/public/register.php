<?php
/**
 * register.php  (Figma: 13 Create account, plus the name field from 02 Create organisation)
 * ------------------------------------------------------------------
 * Creates a new organisation and its first admin (the "owner"),
 * then signs them straight in.
 *
 * Validation happens twice:
 *   - in the browser (assets/js/forms.js) so people get instant help
 *   - here on the server, which is the check that actually counts
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

redirect_if_logged_in();

// What the user typed, so the form can be filled in again after an error.
// (We never send passwords back to the browser.)
$form = [
    'full_name'         => '',
    'organisation_name' => '',
    'email'             => '',
];
$errors = [];

if (is_post()) {
    verify_csrf();

    $form['full_name']         = trim((string) ($_POST['full_name'] ?? ''));
    $form['organisation_name'] = trim((string) ($_POST['organisation_name'] ?? ''));
    $form['email']             = trim((string) ($_POST['email'] ?? ''));
    $password                  = (string) ($_POST['password'] ?? '');
    $confirmPassword           = (string) ($_POST['confirm_password'] ?? '');
    $agreed                    = isset($_POST['agree']);

    // --- Check each field -------------------------------------
    $nameLength = mb_strlen($form['full_name']);
    if ($nameLength < 2 || $nameLength > 100) {
        $errors['full_name'] = 'Enter your full name (2 to 100 characters).';
    }

    $organisationLength = mb_strlen($form['organisation_name']);
    if ($organisationLength < 2 || $organisationLength > 120) {
        $errors['organisation_name'] = 'Enter your organisation name (2 to 120 characters).';
    }

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 255) {
        $errors['email'] = 'Enter a valid work email address, like name@company.co.uk.';
    }

    $problems = password_problems($password);
    if ($problems) {
        $errors['password'] = implode(' ', $problems);
    }

    if ($confirmPassword !== $password) {
        $errors['confirm_password'] = 'The two passwords do not match.';
    }

    if (!$agreed) {
        $errors['agree'] = 'Please agree to the Terms of use and Privacy notice.';
    }

    // --- Save if everything is fine ----------------------------
    if (!$errors) {
        $userId = register_account($form['full_name'], $form['organisation_name'], $form['email'], $password);

        if ($userId === null) {
            // Note for the team: telling people an email is already
            // registered does reveal that the account exists. It is
            // normal on sign-up pages, and the login lockout limits
            // abuse. Adding email verification later would remove it.
            $errors['email'] = 'An account with this email already exists. Try signing in instead.';
        } else {
            $statement = db()->prepare('SELECT * FROM users WHERE id = ?');
            $statement->execute([$userId]);
            log_user_in($statement->fetch());

            set_flash('success', 'Welcome to Keyline! Your account and organisation are ready.');
            redirect('dashboard.php');
        }
    }
}

page_start_auth('Create account');
?>

<div class="form-heading">
    <p class="eyebrow">Step 1 of 3</p>
    <h1>Create your account</h1>
    <p class="muted">Set up your admin login first. You can add your staff straight after.</p>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">Please fix the highlighted fields below.</div>
<?php endif; ?>

<form method="post" action="register.php" class="stack" data-submit-once>
    <?= csrf_field() ?>

    <?php text_field('full_name', 'Full name', $form['full_name'], $errors['full_name'] ?? null, 'text', [
        'autocomplete' => 'name',
        'required'     => true,
        'maxlength'    => 100,
    ]); ?>

    <?php text_field('organisation_name', 'Organisation name', $form['organisation_name'], $errors['organisation_name'] ?? null, 'text', [
        'autocomplete' => 'organization',
        'required'     => true,
        'maxlength'    => 120,
    ]); ?>

    <?php text_field('email', 'Work email', $form['email'], $errors['email'] ?? null, 'email', [
        'autocomplete' => 'email',
        'required'     => true,
        'maxlength'    => 255,
    ]); ?>

    <div>
        <?php password_field('password', 'Password', $errors['password'] ?? null, [
            'autocomplete' => 'new-password',
            'required'     => true,
            'minlength'    => PASSWORD_MIN_LENGTH,
            'maxlength'    => PASSWORD_MAX_BYTES,
        ]); ?>

        <!-- forms.js ticks these off as the user types -->
        <ul class="password-rules" data-password-rules="field-password" aria-live="polite">
            <li data-rule="length"><?= icon('check') ?>At least <?= PASSWORD_MIN_LENGTH ?> characters</li>
            <li data-rule="case"><?= icon('check') ?>Upper and lower case letters</li>
            <li data-rule="number"><?= icon('check') ?>At least one number or symbol</li>
        </ul>
    </div>

    <?php password_field('confirm_password', 'Confirm password', $errors['confirm_password'] ?? null, [
        'autocomplete' => 'new-password',
        'required'     => true,
        'data-match'   => 'field-password',
    ]); ?>

    <div class="field<?= isset($errors['agree']) ? ' has-error' : '' ?>">
        <label class="checkbox">
            <input type="checkbox" name="agree" value="1" required>
            <span>I agree to the Terms of use and Privacy notice</span>
        </label>
        <?php if (isset($errors['agree'])): ?>
            <p class="field-error"><?= e($errors['agree']) ?></p>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary btn-block" data-loading-text="Creating your account…">Create account</button>
</form>

<hr class="divider">

<p class="switch">Already have an account? <a class="link" href="login.php">Sign in</a></p>

<?php page_end_auth(); ?>
