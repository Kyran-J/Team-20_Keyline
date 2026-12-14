<?php
/**
 * auth.php
 * ------------------------------------------------------------------
 * Everything to do with accounts and signing in:
 *
 *   password_problems()   check a new password against our rules
 *   register_account()    create an organisation and its first admin
 *   attempt_login()       check an email and password, with lockout
 *   log_user_in()         start a fresh signed-in session
 *   current_user()        the signed-in user, or null
 *   require_login()       put this at the top of any private page
 *   logout_user()         end the session completely
 */

declare(strict_types=1);

/**
 * A real bcrypt hash of a random password nobody knows.
 * When someone signs in with an email that has no account, we still
 * check their password against this hash. That makes "no such user"
 * take as long as "wrong password", so attackers cannot use timing to
 * find out which emails have accounts.
 */
const DUMMY_PASSWORD_HASH = '$2y$10$QzCkgQMcjRyyY7D46qOv0OU/AYuJlbkXzl4v0u1tT.FW8EZZ5ugGy';

/**
 * Emails are stored in lower case with no spaces, so "Sam@X.com " and
 * "sam@x.com" are treated as the same account.
 */
function normalise_email(string $email): string
{
    return strtolower(trim($email));
}

// ---------------------------------------------------------------
// Password rules
// The same rules are shown live in the browser by assets/js/forms.js,
// but the server always checks again: never trust the browser.
// ---------------------------------------------------------------

/**
 * Returns a list of problems with the password. An empty list means it is fine.
 */
function password_problems(string $password): array
{
    $problems = [];

    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        $problems[] = 'Use at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if (strlen($password) > PASSWORD_MAX_BYTES) {
        $problems[] = 'Use ' . PASSWORD_MAX_BYTES . ' characters or fewer.';
    }
    if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password)) {
        $problems[] = 'Use both upper and lower case letters.';
    }
    if (!preg_match('/[^a-zA-Z]/', $password)) {
        $problems[] = 'Include at least one number or symbol.';
    }

    return $problems;
}

// ---------------------------------------------------------------
// Registration
// ---------------------------------------------------------------

function email_is_taken(string $email): bool
{
    $statement = db()->prepare('SELECT 1 FROM users WHERE email = ?');
    $statement->execute([normalise_email($email)]);

    return (bool) $statement->fetchColumn();
}

/**
 * Create a new organisation and its first user (the owner).
 * Both rows are saved inside one transaction: either both are saved
 * or neither is, so we never end up with half an account.
 *
 * Returns the new user's ID, or null if the email is already in use.
 */
function register_account(string $fullName, string $organisationName, string $email, string $password): ?int
{
    $email = normalise_email($email);

    if (email_is_taken($email)) {
        return null;
    }

    // The part after the @ becomes the organisation's email domain.
    // It is NOT trusted yet: breach checks only run after the admin
    // proves they own it (domain_verified_at is filled in later).
    $domain = substr(strrchr($email, '@'), 1);

    // password_hash() salts and hashes the password with bcrypt.
    // We never store or log the real password anywhere.
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare('INSERT INTO organisations (name, email_domain) VALUES (?, ?)');
        $statement->execute([$organisationName, $domain]);
        $organisationId = (int) $pdo->lastInsertId();

        $statement = $pdo->prepare(
            'INSERT INTO users (organisation_id, full_name, email, password_hash, role)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$organisationId, $fullName, $email, $hash, 'owner']);
        $userId = (int) $pdo->lastInsertId();

        $pdo->commit();

        return $userId;
    } catch (PDOException $e) {
        $pdo->rollBack();

        // 23000 = a unique rule was broken: someone registered the same
        // email at the same moment. Treat it like "email taken".
        if ($e->getCode() === '23000') {
            return null;
        }

        throw $e;
    }
}

// ---------------------------------------------------------------
// Signing in
// ---------------------------------------------------------------

/**
 * How many times this email has failed to sign in recently.
 * Only failures in the last LOCKOUT_MINUTES count, and only those
 * after the last successful sign-in.
 *
 * We count by email (not by account), so the lockout works the same
 * whether or not the account exists and gives nothing away.
 */
function recent_failed_attempts(string $email): int
{
    $statement = db()->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE email = ?
           AND was_successful = 0
           AND attempted_at > (NOW() - INTERVAL ? MINUTE)
           AND attempted_at > COALESCE(
                 (SELECT MAX(attempted_at) FROM login_attempts AS ok
                  WHERE ok.email = ? AND ok.was_successful = 1),
                 '1970-01-01')"
    );
    $statement->execute([$email, LOCKOUT_MINUTES, $email]);

    return (int) $statement->fetchColumn();
}

function record_login_attempt(string $email, bool $wasSuccessful): void
{
    $statement = db()->prepare(
        'INSERT INTO login_attempts (email, ip_address, was_successful) VALUES (?, ?, ?)'
    );
    $statement->execute([$email, client_ip(), $wasSuccessful ? 1 : 0]);
}

/**
 * Check an email and password.
 *
 * Returns ['ok' => true, 'user' => [...]] on success, or
 *         ['ok' => false, 'error' => 'message to show'] on failure.
 */
function attempt_login(string $email, string $password): array
{
    $email = normalise_email($email);

    // 1. Stop here if there have been too many failures recently.
    if (recent_failed_attempts($email) >= MAX_LOGIN_ATTEMPTS) {
        return [
            'ok'    => false,
            'error' => 'Too many failed attempts. Please wait ' . LOCKOUT_MINUTES . ' minutes and try again.',
        ];
    }

    // 2. Look the user up.
    $statement = db()->prepare('SELECT * FROM users WHERE email = ?');
    $statement->execute([$email]);
    $user = $statement->fetch();

    // 3. Check the password. If there is no user we still run
    //    password_verify() on a dummy hash so both cases take the same time.
    $hashToCheck = $user ? $user['password_hash'] : DUMMY_PASSWORD_HASH;
    $passwordIsCorrect = password_verify($password, $hashToCheck);

    if (!$user || !$passwordIsCorrect) {
        record_login_attempt($email, false);

        // One message for both cases, so attackers cannot tell
        // "no such account" apart from "wrong password".
        return ['ok' => false, 'error' => 'Email or password is incorrect.'];
    }

    // 4. Success. Record it (this also resets the lockout count, see
    //    recent_failed_attempts) and remember when they last signed in.
    record_login_attempt($email, true);
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);

    // 5. If PHP now has a stronger default hashing setting, upgrade the
    //    stored hash while we have the real password in memory.
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    return ['ok' => true, 'user' => $user];
}

/**
 * Start a signed-in session for this user.
 */
function log_user_in(array $user): void
{
    // Give the visitor a brand new session ID. This stops "session
    // fixation", where an attacker plants a session ID before login.
    session_regenerate_id(true);

    $_SESSION['user_id']         = (int) $user['id'];
    $_SESSION['organisation_id'] = (int) $user['organisation_id'];
    $_SESSION['last_activity']   = time();

    // A new CSRF token for the new session.
    unset($_SESSION['csrf_token']);
}

// ---------------------------------------------------------------
// Who is signed in?
// ---------------------------------------------------------------

/**
 * The signed-in user with their organisation name, or null.
 * We read the user from the database on every page (not just from the
 * session) so a deleted account is signed out straight away.
 */
function current_user(): ?array
{
    static $user = false;

    if ($user !== false) {
        return $user;
    }

    if (empty($_SESSION['user_id'])) {
        return $user = null;
    }

    $statement = db()->prepare(
        'SELECT users.id, users.organisation_id, users.full_name, users.email, users.role,
                users.last_login_at, organisations.name AS organisation_name,
                organisations.email_domain, organisations.domain_verified_at
         FROM users
         JOIN organisations ON organisations.id = users.organisation_id
         WHERE users.id = ?'
    );
    $statement->execute([$_SESSION['user_id']]);

    return $user = ($statement->fetch() ?: null);
}

/**
 * Put this at the top of every page that needs a signed-in user.
 * It also signs people out after SESSION_TIMEOUT_MINUTES of inactivity.
 */
function require_login(): array
{
    $lastActivity = $_SESSION['last_activity'] ?? 0;

    if (!empty($_SESSION['user_id']) && time() - $lastActivity > SESSION_TIMEOUT_MINUTES * 60) {
        logout_user();
        start_secure_session();
        set_flash('info', 'You were signed out after ' . SESSION_TIMEOUT_MINUTES . ' minutes of inactivity.');
        redirect('login.php');
    }

    $user = current_user();

    if ($user === null) {
        logout_user();
        start_secure_session();
        set_flash('info', 'Please sign in to continue.');
        redirect('login.php');
    }

    $_SESSION['last_activity'] = time();

    return $user;
}

/**
 * Use on the sign-in and register pages: people who are already
 * signed in go straight to the dashboard.
 */
function redirect_if_logged_in(): void
{
    if (!empty($_SESSION['user_id']) && current_user() !== null) {
        redirect('dashboard.php');
    }
}

/**
 * End the session completely: empty it, delete the cookie, destroy it.
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $params['path'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
