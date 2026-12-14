<?php
/**
 * login.php
 * ---------------------------------------------------------------------------
 * Sign-in page. Authenticates against the `users` table using
 * password_verify() on the stored bcrypt hash.
 *
 * Default seeded account:
 *     username: admin
 *     password: admin123
 * ---------------------------------------------------------------------------
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// If already logged in, go to dashboard.
if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $errors[] = 'Both username and password are required.';
        } else {
            // Prepared statement -- never interpolate user input into SQL.
            $stmt = $pdo->prepare(
                'SELECT id, username, email, password_hash, role
                 FROM users
                 WHERE username = :u
                 LIMIT 1'
            );
            $stmt->execute([':u' => $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Regenerate session id to prevent fixation.
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'       => (int)$user['id'],
                    'username' => $user['username'],
                    'email'    => $user['email'],
                    'role'     => $user['role'],
                ];
                flash_set('success', 'Welcome back, ' . $user['username'] . '!');
                redirect('index.php');
            } else {
                $errors[] = 'Invalid username or password.';
                // Small delay to slow brute-force attempts on local dev.
                usleep(300000);
            }
        }
    }
}

$page_title = 'Sign in';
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
      <h1>Sign in</h1>
      <p class="sub">Real Estate Property &amp; Inquiry Manager</p>

      <?php if ($errors): ?>
        <div class="flash flash-error">
          <?= e(implode(' ', $errors)) ?>
        </div>
      <?php endif; ?>

      <form method="post" data-validate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="username">Username</label>
          <input class="form-control" type="text" id="username" name="username"
                 value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input class="form-control" type="password" id="password" name="password" required>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Sign in</button>
        </div>
      </form>

      <p class="footer-link">
        No account? <a href="register.php">Create one</a><br>
        <span class="muted">Default: admin / admin123</span>
      </p>
    </div>
  </div>
</body>
</html>
