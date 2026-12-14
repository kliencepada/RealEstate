<?php
/**
 * config/db.php
 * ---------------------------------------------------------------------------
 * PDO database connection for the Real Estate app (XAMPP local MySQL).
 *
 *   Host      : localhost
 *   Username  : root
 *   Password  : (empty)
 *   Database  : realstate
 *
 * All queries elsewhere MUST use prepared statements through this $pdo.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

define('DB_HOST', 'localhost');
define('DB_NAME', 'realstate');
define('DB_USER', 'root');
define('DB_PASS', '');   // XAMPP default: empty password for root
define('DB_CHARSET', 'utf8mb4');

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,      // throw on error
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,            // assoc arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                       // real prepared statements
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Friendly message for local development; never leak credentials.
    http_response_code(500);
    die(
        "Database connection failed.<br><br>"
        . "Could not connect to MySQL on <code>" . htmlspecialchars(DB_HOST)
        . "</code> as <code>" . htmlspecialchars(DB_USER)
        . "</code> using database <code>" . htmlspecialchars(DB_NAME) . "</code>.<br><br>"
        . "<strong>Check that:</strong><br>"
        . "1. XAMPP MySQL service is running (XAMPP Control Panel &rarr; Start MySQL).<br>"
        . "2. The <code>realstate</code> database exists (import <code>realstate_schema.sql</code>).<br>"
        . "3. Credentials in <code>config/db.php</code> match your XAMPP setup.<br><br>"
        . "<em>Technical detail:</em> " . htmlspecialchars($e->getMessage())
    );
}
