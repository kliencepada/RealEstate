<?php
/**
 * register.php
 * ---------------------------------------------------------------------------
 * Self-service registration page.
 * Stores new users with password_hash() (bcrypt) and role 'agent'.
 * Demonstrates the secure hashing pattern required by the assignment.
 * ---------------------------------------------------------------------------
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$form = ['username' => '', 'email' => '', 'password' => '', 'confirm' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $form['username'] = trim($_POST['username'] ?? '');
        $form['email']    = trim($_POST['email'] ?? '');
        $form['password'] = $_POST['password'] ?? '';
        $form['confirm']  = $_POST['confirm'] ?? '';

        // ---- Server-side validation ----
        if ($form['username'] === '') {
            $errors[] = 'Username is required.';
        } elseif (mb_strlen($form['username']) < 3) {
            $errors[] = 'Username must be at least 3 characters.';
        }

        if ($form['email'] === '') {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email address is not valid.';
        }

        if ($form['password'] === '') {
            $errors[] = 'Password is required.';
        } elseif (mb_strlen($form['password']) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        } elseif ($form['password'] !== $form['confirm']) {
            $errors[] = 'Password and confirmation do not match.';
        }

        // ---- Uniqueness checks via prepared statements ----
        if (!$errors) {
            $chk = $pdo->prepare('SELECT 1 FROM users WHERE username = :u LIMIT 1');
            $chk->execute([':u' => $form['username']]);
            if ($chk->fetch()) {
                $errors[] = 'That username is already taken.';
            }
        }
        if (!$errors) {
            $chk = $pdo->prepare('SELECT 1 FROM users WHERE email = :e LIMIT 1');
            $chk->execute([':e' => $form['email']]);
            if ($chk->fetch()) {
                $errors[] = 'That email is already registered.';
            }
        }

        // ---- Insert with password_hash() (bcrypt, cost 10) ----
        if (!$errors) {
            $hash = password_hash($form['password'], PASSWORD_DEFAULT);
            $ins = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash, role)
                 VALUES (:u, :e, :h, :r)'
            );
            $ok = $ins->execute([
                ':u' => $form['username'],
                ':e' => $form['email'],
                ':h' => $hash,
                ':r' => 'agent',
            ]);

            if ($ok) {
                flash_set('success', 'Account created. You can now sign in.');
                redirect('login.php');
            } else {
                $errors[] = 'Could not create the account. Please try again.';
            }
        }
    }
}

$page_title = 'Register';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title) ?> &middot; Real Estate Manager</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="auth-page">
    <div class="auth-card">
      <div class="auth-logo">RE</div>
      <h1>Create account</h1>
      <p class="sub">New accounts get the <code>agent</code> role.</p>

      <?php if ($errors): ?>
        <div class="flash flash-error"><?= e(implode(' ', $errors)) ?></div>
      <?php endif; ?>

      <form method="post" data-validate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="username">Username</label>
          <input class="form-control" type="text" id="username" name="username"
                 value="<?= e($form['username']) ?>" required minlength="3">
        </div>
        <div class="form-group">
          <label for="email">Email</label>
          <input class="form-control" type="email" id="email" name="email"
                 value="<?= e($form['email']) ?>" required>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input class="form-control" type="password" id="password" name="password"
                 required minlength="6">
          <span class="hint">Minimum 6 characters. Stored as a bcrypt hash.</span>
        </div>
        <div class="form-group">
          <label for="confirm">Confirm password</label>
          <input class="form-control" type="password" id="confirm" name="confirm" required>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Create account</button>
        </div>
      </form>

      <p class="footer-link">
        Already registered? <a href="login.php">Sign in</a>
      </p>
    </div>
  </div>
</body>
</html>
