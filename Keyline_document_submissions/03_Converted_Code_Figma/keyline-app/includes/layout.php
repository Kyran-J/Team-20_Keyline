<?php
/**
 * layout.php
 * ------------------------------------------------------------------
 * The shared HTML that wraps every page, so each page file only holds
 * its own content. There are two layouts, matching the Figma file:
 *
 *   page_start_auth() / page_end_auth()
 *       Split screen with the dark brand panel on the left.
 *       Used by Login, Create account and Forgot password.
 *
 *   page_start_app() / page_end_app()
 *       Dark sidebar, top bar and content area.
 *       Used by every page you see after signing in.
 *
 * Also here: icon(), text_field(), password_field() and flash_message().
 */

declare(strict_types=1);

// ---------------------------------------------------------------
// Icons (simple inline SVGs, coloured by CSS "currentColor")
// ---------------------------------------------------------------

function icon(string $name): string
{
    $paths = [
        'shield'       => '<path d="M12 3l7 3v5c0 4.4-2.9 8.3-7 10-4.1-1.7-7-5.6-7-10V6z"/><path d="M9 12l2 2 4-4"/>',
        'shield-alert' => '<path d="M12 3l7 3v5c0 4.4-2.9 8.3-7 10-4.1-1.7-7-5.6-7-10V6z"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
        'dashboard'    => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'users'        => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.4 3.4-5.5 6.5-5.5s5.7 2.1 6.5 5.5"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18 14.8c1.8.7 3 2.6 3.5 5.2"/>',
        'mail'         => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5L12 13l8.5-6.5"/>',
        'file'         => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 12h6M9 16h6"/>',
        'settings'     => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'logout'       => '<path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3"/><path d="M16 16l4-4-4-4"/><path d="M20 12H9"/>',
        'check'        => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'plus'         => '<path d="M12 5v14M5 12h14"/>',
        'trash'        => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>',
        'lock'         => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'chart'        => '<path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 16v-5M12 16V8M16 16v-3"/>',
        'globe'        => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/>',
    ];

    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . ($paths[$name] ?? '') . '</svg>';
}

/**
 * "Sam Okafor" becomes "SO". Used for the round avatars.
 */
function initials(string $name): string
{
    $letters = '';
    foreach (array_slice(preg_split('/\s+/', trim($name)) ?: [], 0, 2) as $word) {
        $letters .= mb_strtoupper(mb_substr($word, 0, 1));
    }

    return $letters;
}

// ---------------------------------------------------------------
// The <head> shared by both layouts
// ---------------------------------------------------------------

function html_head(string $title, string $bodyClass): void
{
    ?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap">
    <link rel="stylesheet" href="assets/css/keyline.css">
    <script src="assets/js/forms.js" defer></script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to main content</a>
    <?php
}

// ---------------------------------------------------------------
// Layout 1: sign-in pages
// ---------------------------------------------------------------

function page_start_auth(string $title): void
{
    html_head($title, 'auth');
    ?>
<div class="auth-layout">
    <aside class="brand-panel">
        <a class="logo logo-on-dark" href="login.php"><?= icon('shield') ?><span>Keyline</span></a>

        <div class="pitch">
            <p class="pitch-title">Security your whole team understands.</p>
            <ul class="benefits">
                <li><span class="benefit-icon"><?= icon('mail') ?></span>Practice phishing emails that teach, not blame</li>
                <li><span class="benefit-icon"><?= icon('shield-alert') ?></span>Alerts when staff accounts appear in data breaches</li>
                <li><span class="benefit-icon"><?= icon('dashboard') ?></span>One dashboard and one score for your whole organisation</li>
            </ul>
        </div>

        <p class="brand-footer">Keyline · Team 20 · starter code</p>
    </aside>

    <main id="main" class="form-area">
        <div class="form-box">
    <?php
}

function page_end_auth(): void
{
    ?>
        </div>
    </main>
</div>
</body>
</html>
    <?php
}

// ---------------------------------------------------------------
// Layout 2: pages after signing in
// ---------------------------------------------------------------

/**
 * $active is the sidebar item to highlight, for example 'dashboard' or 'staff'.
 */
function page_start_app(string $title, string $active, array $user): void
{
    // Sidebar items. 'page' => null means the module is not built yet.
    $navItems = [
        'dashboard' => ['label' => 'Dashboard',          'icon' => 'dashboard',    'page' => 'dashboard.php'],
        'staff'     => ['label' => 'Staff',              'icon' => 'users',        'page' => 'staff.php'],
        'phishing'  => ['label' => 'Phishing simulator', 'icon' => 'mail',         'page' => null],
        'breach'    => ['label' => 'Breach detection',   'icon' => 'shield-alert', 'page' => null],
        'reports'   => ['label' => 'Reports',            'icon' => 'file',         'page' => null],
        'settings'  => ['label' => 'Settings',           'icon' => 'settings',     'page' => null],
    ];

    html_head($title, 'app');
    ?>
<div class="app-shell">
    <aside class="sidebar">
        <a class="logo logo-on-dark" href="dashboard.php"><?= icon('shield') ?><span>Keyline</span></a>
        <p class="menu-label">Menu</p>

        <nav aria-label="Main">
            <ul class="nav-list">
                <?php foreach ($navItems as $key => $item): ?>
                    <?php if ($item['page'] !== null): ?>
                        <li>
                            <a class="nav-item<?= $key === $active ? ' is-active' : '' ?>"
                               href="<?= e($item['page']) ?>"
                               <?= $key === $active ? 'aria-current="page"' : '' ?>>
                                <?= icon($item['icon']) ?><?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>

            <!-- Modules that are not built yet. When you build one, give it a 'page' above. -->
            <p class="menu-label">Coming soon</p>
            <ul class="nav-list">
                <?php foreach ($navItems as $item): ?>
                    <?php if ($item['page'] === null): ?>
                        <li>
                            <span class="nav-item is-disabled" aria-disabled="true">
                                <?= icon($item['icon']) ?><?= e($item['label']) ?>
                            </span>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="org-card">
            <span class="avatar avatar-on-dark"><?= e(initials($user['organisation_name'])) ?></span>
            <div>
                <strong><?= e($user['organisation_name']) ?></strong>
                <span><?= e($user['full_name']) ?> · <?= e(ucfirst($user['role'])) ?></span>
            </div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <p class="topbar-title"><?= e($title) ?></p>
            <div class="topbar-user">
                <span class="avatar" title="<?= e($user['full_name']) ?>"><?= e(initials($user['full_name'])) ?></span>
                <form method="post" action="logout.php">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-secondary btn-small"><?= icon('logout') ?>Sign out</button>
                </form>
            </div>
        </header>

        <main id="main" class="content">
            <?php flash_message(); ?>
    <?php
}

function page_end_app(): void
{
    ?>
        </main>
    </div>
</div>
</body>
</html>
    <?php
}

// ---------------------------------------------------------------
// Small building blocks for pages
// ---------------------------------------------------------------

/**
 * Show the one-off message saved with set_flash(), if there is one.
 */
function flash_message(): void
{
    $flash = get_flash();

    if ($flash === null) {
        return;
    }

    // Only allow the types we have styles for.
    $type = in_array($flash['type'], ['success', 'info', 'danger'], true) ? $flash['type'] : 'info';

    echo '<div class="alert alert-' . $type . '" role="status">' . e($flash['message']) . '</div>';
}

/**
 * Turn ['autocomplete' => 'email', 'required' => true] into
 * ' autocomplete="email" required' for an HTML tag.
 */
function html_attributes(array $attributes): string
{
    $html = '';

    foreach ($attributes as $name => $value) {
        if ($value === true) {
            $html .= ' ' . e($name);
        } elseif ($value !== false && $value !== null) {
            $html .= ' ' . e($name) . '="' . e((string) $value) . '"';
        }
    }

    return $html;
}

/**
 * A label, an input and (if there is one) an error message.
 */
function text_field(string $name, string $label, string $value = '', ?string $error = null, string $type = 'text', array $attributes = []): void
{
    $id = 'field-' . $name;
    $describedBy = $error ? ' aria-invalid="true" aria-describedby="' . e($id) . '-error"' : '';
    ?>
    <div class="field<?= $error ? ' has-error' : '' ?>">
        <label for="<?= e($id) ?>"><?= e($label) ?></label>
        <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>"
               value="<?= e($value) ?>"<?= $describedBy ?><?= html_attributes($attributes) ?>>
        <?php if ($error): ?>
            <p class="field-error" id="<?= e($id) ?>-error"><?= e($error) ?></p>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Like text_field(), but for passwords: it never prints the value back
 * into the page, and it adds a Show / Hide button (see forms.js).
 */
function password_field(string $name, string $label, ?string $error = null, array $attributes = []): void
{
    $id = 'field-' . $name;
    $describedBy = $error ? ' aria-invalid="true" aria-describedby="' . e($id) . '-error"' : '';
    ?>
    <div class="field<?= $error ? ' has-error' : '' ?>">
        <label for="<?= e($id) ?>"><?= e($label) ?></label>
        <div class="input-with-button">
            <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="password"<?= $describedBy ?><?= html_attributes($attributes) ?>>
            <button type="button" class="toggle-password" data-toggle-password="<?= e($id) ?>" aria-pressed="false">Show</button>
        </div>
        <?php if ($error): ?>
            <p class="field-error" id="<?= e($id) ?>-error"><?= e($error) ?></p>
        <?php endif; ?>
    </div>
    <?php
}
