<?php
/**
 * includes/functions.php
 * ---------------------------------------------------------------------------
 * Shared helpers: session bootstrap, auth checks, escaping, flash messages,
 * and small convenience functions used across every page.
 *
 * Every page that needs the database starts with:
 *     require_once __DIR__ . '/../config/db.php';
 *     require_once __DIR__ . '/../includes/functions.php';
 *
 * Auth pages additionally require auth_require_login() etc.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

// ----------------------------------------------------------------------
// Session bootstrap (one place, so every page behaves the same)
// ----------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ----------------------------------------------------------------------
// HTML escaping helper -- ALWAYS use this for any dynamic text.
// ----------------------------------------------------------------------
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// ----------------------------------------------------------------------
// Flash messages (set in one request, shown in the next)
// ----------------------------------------------------------------------
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ----------------------------------------------------------------------
// Auth helpers
// ----------------------------------------------------------------------
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function auth_require_login(): void
{
    if (!is_logged_in()) {
        flash_set('info', 'Please sign in to continue.');
        header('Location: login.php');
        exit;
    }
}

// ----------------------------------------------------------------------
// Currency / value formatting
// ----------------------------------------------------------------------
function format_money($amount): string
{
    return '₱ ' . number_format((float)$amount, 2);
}

function format_date(?string $date): string
{
    if (!$date) return '—';
    $ts = strtotime($date);
    return $ts ? date('M d, Y', $ts) : e($date);
}

// ----------------------------------------------------------------------
// CSRF token (used on every POST form)
// ----------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
         . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token)
        && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// ----------------------------------------------------------------------
// Small redirect helper
// ----------------------------------------------------------------------
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}
