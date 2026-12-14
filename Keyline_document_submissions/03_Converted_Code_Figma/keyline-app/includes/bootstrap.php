<?php
/**
 * bootstrap.php
 * ------------------------------------------------------------------
 * Every page in public/ starts with this one line:
 *
 *     require __DIR__ . '/../includes/bootstrap.php';
 *
 * It loads all the shared code and starts the session, so each page
 * can get straight on with its own job.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';

start_secure_session();
send_security_headers();
