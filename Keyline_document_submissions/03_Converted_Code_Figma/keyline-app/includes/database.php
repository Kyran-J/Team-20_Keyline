<?php
/**
 * database.php
 * ------------------------------------------------------------------
 * One function, db(), that gives you a connection to MySQL.
 *
 * Usage anywhere in the app:
 *
 *     $statement = db()->prepare('SELECT * FROM users WHERE id = ?');
 *     $statement->execute([$userId]);
 *     $user = $statement->fetch();
 *
 * ALWAYS use prepare() with ? placeholders for anything that came from
 * a user. Never glue user input into an SQL string. Placeholders are
 * what stop SQL injection.
 */

declare(strict_types=1);

function db(): PDO
{
    // "static" means the connection is made once per page load and then
    // reused, instead of reconnecting every time db() is called.
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST
         . ';port=' . DB_PORT
         . ';dbname=' . DB_NAME
         . ';charset=utf8mb4';

    $options = [
        // Throw an exception when a query fails, so errors are never silent.
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Return rows as ['column' => value] arrays.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Use real prepared statements in MySQL, not PHP imitations.
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Write the real reason to the server log for developers...
        error_log('Keyline database connection failed: ' . $e->getMessage());

        // ...but only show a general message to the visitor.
        http_response_code(500);
        $detail = APP_DEBUG
            ? '<p><code>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</code></p>'
            : '';
        exit('<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8"><title>Database error</title></head>'
            . '<body style="font-family:sans-serif;padding:40px">'
            . '<h1>Keyline cannot reach the database</h1>'
            . '<p>Check that MySQL is running and that the settings in includes/config.php are correct.</p>'
            . $detail
            . '</body></html>');
    }

    return $pdo;
}
