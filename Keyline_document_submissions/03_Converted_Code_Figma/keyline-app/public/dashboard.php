<?php
/**
 * dashboard.php  (Figma: 03 Dashboard)
 * ------------------------------------------------------------------
 * The first page after signing in. For now it shows:
 *   - a few real numbers from the database
 *   - a getting-started checklist
 *   - the modules that are planned (as cards, like the Figma design)
 *   - the signed-in user's recent sign-in activity
 *
 * As each module is built, replace its "Planned" card with real data.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
$organisationId = (int) $user['organisation_id'];

// --- Numbers for the stat cards ---------------------------------
// Every query is limited to the signed-in user's organisation, so one
// organisation can never see another one's data.
$statement = db()->prepare('SELECT COUNT(*) FROM staff_members WHERE organisation_id = ?');
$statement->execute([$organisationId]);
$staffCount = (int) $statement->fetchColumn();

$statement = db()->prepare('SELECT COUNT(*) FROM users WHERE organisation_id = ?');
$statement->execute([$organisationId]);
$adminCount = (int) $statement->fetchColumn();

$domainVerified = $user['domain_verified_at'] !== null;

// --- Recent sign-in activity for this user's email -------------
$statement = db()->prepare(
    'SELECT attempted_at, ip_address, was_successful
     FROM login_attempts
     WHERE email = ?
     ORDER BY attempted_at DESC, id DESC
     LIMIT 5'
);
$statement->execute([$user['email']]);
$recentSignIns = $statement->fetchAll();

// --- Greeting based on the time of day --------------------------
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', $user['full_name'])[0];

// --- Getting-started checklist ----------------------------------
$checklist = [
    ['label' => 'Create your Keyline account',      'done' => true,             'link' => null],
    ['label' => 'Add your staff',                   'done' => $staffCount > 0,  'link' => 'staff.php'],
    ['label' => 'Verify your email domain',         'done' => $domainVerified,  'link' => null],
    ['label' => 'Send your first practice campaign', 'done' => false,           'link' => null],
];

// --- Module cards (from the 8-month plan) -----------------------
$modules = [
    ['name' => 'Phishing simulator', 'icon' => 'mail',         'text' => 'Send practice phishing emails and teach anyone who clicks.', 'when' => 'Jan to Feb'],
    ['name' => 'Breach detection',   'icon' => 'shield-alert', 'text' => 'Check staff email addresses against known data breaches.',    'when' => 'Mar to Apr'],
    ['name' => 'Reports',            'icon' => 'chart',        'text' => 'A monthly summary to share with your team or clients.',      'when' => 'May'],
];

page_start_app('Dashboard', 'dashboard', $user);
?>

<div class="page-header">
    <div>
        <h1><?= e($greeting) ?>, <?= e($firstName) ?></h1>
        <p class="muted">Here is how <?= e($user['organisation_name']) ?> is doing.</p>
    </div>
    <a class="btn btn-primary" href="staff.php"><?= icon('plus') ?>Add staff</a>
</div>

<section class="stat-grid" aria-label="Key numbers">
    <div class="card stat">
        <p class="stat-label"><span class="stat-icon"><?= icon('users') ?></span>Staff added</p>
        <p class="stat-value"><?= $staffCount ?></p>
        <p class="stat-caption"><?= $staffCount === 0 ? 'Add your team to get started' : 'People Keyline can protect' ?></p>
    </div>
    <div class="card stat">
        <p class="stat-label"><span class="stat-icon"><?= icon('lock') ?></span>Admins</p>
        <p class="stat-value"><?= $adminCount ?></p>
        <p class="stat-caption">People who can sign in to Keyline</p>
    </div>
    <div class="card stat">
        <p class="stat-label"><span class="stat-icon"><?= icon('globe') ?></span>Email domain</p>
        <p class="stat-value stat-value-small"><?= e($user['email_domain']) ?></p>
        <p class="stat-caption">
            <?php if ($domainVerified): ?>
                <span class="badge badge-success">Verified</span>
            <?php else: ?>
                <span class="badge badge-warning">Not verified yet</span>
            <?php endif; ?>
        </p>
    </div>
</section>

<div class="two-columns">
    <section class="card">
        <h2>Getting started</h2>
        <ul class="checklist">
            <?php foreach ($checklist as $step): ?>
                <li class="<?= $step['done'] ? 'is-done' : '' ?>">
                    <span class="check-circle"><?= $step['done'] ? icon('check') : '' ?></span>
                    <span><?= e($step['label']) ?></span>
                    <?php if (!$step['done'] && $step['link']): ?>
                        <a class="link" href="<?= e($step['link']) ?>">Start</a>
                    <?php elseif (!$step['done']): ?>
                        <span class="badge badge-neutral">Coming soon</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="card">
        <h2>Your recent sign-ins</h2>
        <p class="muted small">If you do not recognise one of these, change your password.</p>
        <table class="table">
            <thead>
                <tr><th scope="col">When</th><th scope="col">IP address</th><th scope="col">Result</th></tr>
            </thead>
            <tbody>
                <?php foreach ($recentSignIns as $attempt): ?>
                    <tr>
                        <td><?= e(date('j M Y, H:i', strtotime($attempt['attempted_at']))) ?></td>
                        <td><?= e($attempt['ip_address']) ?></td>
                        <td>
                            <?php if ($attempt['was_successful']): ?>
                                <span class="badge badge-success">Signed in</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Failed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentSignIns): ?>
                    <tr><td colspan="3" class="muted">No sign-ins recorded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</div>

<section aria-labelledby="modules-heading">
    <h2 id="modules-heading" class="section-title">Modules</h2>
    <div class="module-grid">
        <?php foreach ($modules as $module): ?>
            <div class="card module">
                <div class="module-top">
                    <span class="stat-icon"><?= icon($module['icon']) ?></span>
                    <span class="badge badge-neutral">Planned · <?= e($module['when']) ?></span>
                </div>
                <h3><?= e($module['name']) ?></h3>
                <p class="muted"><?= e($module['text']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php page_end_app(); ?>
