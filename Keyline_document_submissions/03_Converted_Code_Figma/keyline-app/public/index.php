<?php
/**
 * index.php
 * ------------------------------------------------------------------
 * The front door. Signed-in users go to the dashboard,
 * everyone else goes to the sign-in page.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

if (current_user() !== null) {
    redirect('dashboard.php');
}

redirect('login.php');
