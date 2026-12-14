<?php
/**
 * index.php (project root)
 * ------------------------------------------------------------------
 * Only used on XAMPP, where the whole keyline-app folder sits inside
 * htdocs. It sends visitors to the public/ folder, where the real
 * pages live. Docker serves public/ directly, so it never sees this.
 */

header('Location: public/');
exit;
