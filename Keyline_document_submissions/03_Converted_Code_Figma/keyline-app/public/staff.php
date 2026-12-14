<?php
/**
 * staff.php  (Figma: 04 Staff and 15 Add staff member)
 * ------------------------------------------------------------------
 * Lists the organisation's staff and lets an admin add or remove people.
 * This is the first page that uses a table from database/02_modules.sql
 * (staff_members), so it is a good example to copy for new pages.
 *
 * The pattern used here is called Post/Redirect/Get:
 *   1. The form POSTs to this page.
 *   2. We check it, save it, set a flash message...
 *   3. ...and REDIRECT back here, so refreshing the page does not
 *      submit the form a second time.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
$organisationId = (int) $user['organisation_id'];

$form = ['full_name' => '', 'email' => '', 'department' => '', 'in_phishing_tests' => true, 'check_breaches' => true];
$errors = [];

if (is_post()) {
    verify_csrf();

    $action = (string) ($_POST['action'] ?? '');

    // ---------------------------------------------------------
    // Add a staff member
    // ---------------------------------------------------------
    if ($action === 'add') {
        $form['full_name']         = trim((string) ($_POST['full_name'] ?? ''));
        $form['email']             = strtolower(trim((string) ($_POST['email'] ?? '')));
        $form['department']        = trim((string) ($_POST['department'] ?? ''));
        $form['in_phishing_tests'] = isset($_POST['in_phishing_tests']);
        $form['check_breaches']    = isset($_POST['check_breaches']);

        $nameLength = mb_strlen($form['full_name']);
        if ($nameLength < 2 || $nameLength > 100) {
            $errors['full_name'] = 'Enter their full name (2 to 100 characters).';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 255) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (mb_strlen($form['department']) > 60) {
            $errors['department'] = 'Keep the department under 60 characters.';
        }

        if (!$errors) {
            $statement = db()->prepare('SELECT 1 FROM staff_members WHERE organisation_id = ? AND email = ?');
            $statement->execute([$organisationId, $form['email']]);
            if ($statement->fetchColumn()) {
                $errors['email'] = 'This person is already on your staff list.';
            }
        }

        if (!$errors) {
            $statement = db()->prepare(
                'INSERT INTO staff_members (organisation_id, full_name, email, department, in_phishing_tests, check_breaches)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $organisationId,
                $form['full_name'],
                $form['email'],
                $form['department'] === '' ? null : $form['department'],
                $form['in_phishing_tests'] ? 1 : 0,
                $form['check_breaches'] ? 1 : 0,
            ]);

            set_flash('success', $form['full_name'] . ' has been added to your staff list.');
            redirect('staff.php');
        }
    }

    // ---------------------------------------------------------
    // Remove a staff member
    // ---------------------------------------------------------
    if ($action === 'remove') {
        $staffId = (int) ($_POST['staff_id'] ?? 0);

        // "AND organisation_id = ?" is the important part: it means an
        // admin can only ever delete their OWN organisation's staff,
        // even if they change the ID in the form by hand.
        $statement = db()->prepare('DELETE FROM staff_members WHERE id = ? AND organisation_id = ?');
        $statement->execute([$staffId, $organisationId]);

        if ($statement->rowCount() === 1) {
            set_flash('success', 'The staff member has been removed.');
        } else {
            set_flash('danger', 'That staff member could not be found.');
        }
        redirect('staff.php');
    }
}

// --- Load the list ----------------------------------------------
$statement = db()->prepare(
    'SELECT id, full_name, email, department, in_phishing_tests, check_breaches, created_at
     FROM staff_members
     WHERE organisation_id = ?
     ORDER BY full_name'
);
$statement->execute([$organisationId]);
$staff = $statement->fetchAll();

page_start_app('Staff', 'staff', $user);
?>

<div class="page-header">
    <div>
        <h1>Staff</h1>
        <p class="muted"><?= count($staff) ?> <?= count($staff) === 1 ? 'person' : 'people' ?> at <?= e($user['organisation_name']) ?></p>
    </div>
</div>

<section class="card" aria-labelledby="add-staff-heading">
    <div>
        <h2 id="add-staff-heading">Add staff member</h2>
        <p class="muted small">Only admins get a Keyline login. Staff are just names and emails for tests and breach checks.</p>
    </div>

    <form method="post" action="staff.php" class="stack" data-submit-once>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">

        <div class="form-grid">
            <?php text_field('full_name', 'Full name', $form['full_name'], $errors['full_name'] ?? null, 'text', ['required' => true, 'maxlength' => 100]); ?>
            <?php text_field('email', 'Work email', $form['email'], $errors['email'] ?? null, 'email', ['required' => true, 'maxlength' => 255]); ?>
            <?php text_field('department', 'Department (optional)', $form['department'], $errors['department'] ?? null, 'text', ['maxlength' => 60]); ?>
        </div>

        <div class="form-actions">
            <label class="checkbox">
                <input type="checkbox" name="in_phishing_tests" value="1" <?= $form['in_phishing_tests'] ? 'checked' : '' ?>>
                <span>Include in phishing tests</span>
            </label>
            <label class="checkbox">
                <input type="checkbox" name="check_breaches" value="1" <?= $form['check_breaches'] ? 'checked' : '' ?>>
                <span>Check this email address for breaches</span>
            </label>
            <button type="submit" class="btn btn-primary" data-loading-text="Adding…"><?= icon('plus') ?>Add staff member</button>
        </div>
    </form>
</section>

<section class="card card-flush" aria-labelledby="staff-list-heading">
    <h2 id="staff-list-heading" class="visually-hidden">Staff list</h2>
    <?php if (!$staff): ?>
        <div class="empty-state">
            <span class="stat-icon"><?= icon('users') ?></span>
            <p><strong>No staff yet</strong></p>
            <p class="muted">Add your first person with the form. They will not be emailed until you run a campaign.</p>
        </div>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Department</th>
                    <th scope="col">Phishing tests</th>
                    <th scope="col">Breach checks</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staff as $person): ?>
                    <tr>
                        <td>
                            <div class="person">
                                <span class="avatar"><?= e(initials($person['full_name'])) ?></span>
                                <div>
                                    <strong><?= e($person['full_name']) ?></strong>
                                    <span class="muted small"><?= e($person['email']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?= e($person['department'] ?? '—') ?></td>
                        <td>
                            <?= $person['in_phishing_tests']
                                ? '<span class="badge badge-info">Included</span>'
                                : '<span class="badge badge-neutral">Not included</span>' ?>
                        </td>
                        <td>
                            <?= $person['check_breaches']
                                ? '<span class="badge badge-info">On</span>'
                                : '<span class="badge badge-neutral">Off</span>' ?>
                        </td>
                        <td class="cell-actions">
                            <form method="post" action="staff.php"
                                  data-confirm="Remove <?= e($person['full_name']) ?> from your staff list?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="staff_id" value="<?= (int) $person['id'] ?>">
                                <button type="submit" class="btn btn-ghost btn-small" aria-label="Remove <?= e($person['full_name']) ?>">
                                    <?= icon('trash') ?>Remove
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php page_end_app(); ?>
