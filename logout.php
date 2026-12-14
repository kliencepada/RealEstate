<?php
/**
 * logout.php
 * ---------------------------------------------------------------------------
 * Destroys the session and returns the user to the login page.
 * No HTML output -- pure redirect.
 * ---------------------------------------------------------------------------
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Unset all session variables.
$_SESSION = [];

// Delete the session cookie if it exists.
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// Finally destroy the session.
session_destroy();

// Start fresh so flash_set works.
session_start();
flash_set('info', 'You have been signed out.');
redirect('login.php');
