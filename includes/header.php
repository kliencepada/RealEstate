<?php
/**
 * includes/header.php
 * ---------------------------------------------------------------------------
 * Shared HTML shell: doctype, <head>, top nav + sidebar, flash banner.
 * Pages set $page_title and $active_nav before including this file.
 *
 * Example:
 *     $page_title = 'Properties';
 *     $active_nav = 'properties';
 *     require_once __DIR__ . '/includes/header.php';
 * ---------------------------------------------------------------------------
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user = current_user();
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title ?? 'Dashboard') ?> &middot; Real Estate Manager</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar">
      <div class="brand">
        <span class="brand-mark">RE</span>
        <div class="brand-text">
          <strong>Real Estate</strong>
          <small>Manager</small>
        </div>
      </div>

      <nav class="nav">
        <a href="index.php"           class="<?= ($active_nav ?? '')==='dashboard' ?'is-active':'' ?>">Dashboard</a>
        <a href="properties.php"      class="<?= ($active_nav ?? '')==='properties' ?'is-active':'' ?>">Properties</a>
        <a href="buyers.php"          class="<?= ($active_nav ?? '')==='buyers'     ?'is-active':'' ?>">Buyers</a>
        <a href="agents.php"          class="<?= ($active_nav ?? '')==='agents'     ?'is-active':'' ?>">Agents</a>
        <a href="owners.php"          class="<?= ($active_nav ?? '')==='owners'     ?'is-active':'' ?>">Owners</a>
        <a href="inquiries.php"       class="<?= ($active_nav ?? '')==='inquiries'  ?'is-active':'' ?>">Viewings / Inquiries</a>
        <a href="report.php"          class="<?= ($active_nav ?? '')==='report'     ?'is-active':'' ?>">Inquiry Report</a>
      </nav>

      <?php if ($user): ?>
      <div class="user-card">
        <div class="avatar"><?= e(strtoupper(substr($user['username'],0,1))) ?></div>
        <div>
          <strong><?= e($user['username']) ?></strong>
          <small><?= e($user['role']) ?></small>
        </div>
        <a href="logout.php" class="logout-btn" title="Sign out">&times;</a>
      </div>
      <?php endif; ?>
    </aside>

    <main class="main">
      <header class="topbar">
        <h1 class="page-title"><?= e($page_title ?? 'Dashboard') ?></h1>
        <div class="topbar-actions">
          <?php if ($user): ?>
            <a href="property_add.php" class="btn btn-primary btn-sm">+ New Property</a>
          <?php else: ?>
            <a href="login.php" class="btn btn-primary btn-sm">Sign in</a>
            <a href="register.php" class="btn btn-outline btn-sm">Register</a>
          <?php endif; ?>
        </div>
      </header>

      <?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" role="alert">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <div class="content">
