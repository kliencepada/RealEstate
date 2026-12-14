<?php
/**
 * owner_add.php
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$errors = [];
$form = ['name' => '', 'phone' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $form['name']  = trim($_POST['name']  ?? '');
        $form['phone'] = trim($_POST['phone'] ?? '');
        $form['email'] = trim($_POST['email'] ?? '');

        if ($form['name'] === '') $errors[] = 'Name is required.';
        if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL))
            $errors[] = 'Email is not valid.';

        if (!$errors) {
            $stmt = $pdo->prepare(
                'INSERT INTO owners (name, phone, email) VALUES (:n, :p, :e)'
            );
            if ($stmt->execute([
                ':n' => $form['name'],
                ':p' => $form['phone'] ?: null,
                ':e' => $form['email'] ?: null,
            ])) {
                flash_set('success', 'Owner ' . $form['name'] . ' created.');
                redirect('owners.php');
            }
            $errors[] = 'Insert failed.';
        }
    }
}

$page_title = 'New Owner';
$active_nav = 'owners';
require_once __DIR__ . '/includes/header.php';
?>
<a href="owners.php" class="back-link">&larr; Back to owners</a>
<div class="card card-pad">
  <form method="post" class="form" data-validate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group full">
        <label for="name">Name / Company *</label>
        <input class="form-control" id="name" name="name" maxlength="120"
               value="<?= e($form['name']) ?>" required>
      </div>
      <div class="form-group">
        <label for="phone">Phone</label>
        <input class="form-control" id="phone" name="phone" maxlength="30"
               value="<?= e($form['phone']) ?>">
      </div>
      <div class="form-group">
        <label for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" maxlength="120"
               value="<?= e($form['email']) ?>">
      </div>
    </div>
    <?php if ($errors): ?>
      <div class="flash flash-error" style="margin: 14px 0;"><?= e(implode(' ', $errors)) ?></div>
    <?php endif; ?>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Save owner</button>
      <a href="owners.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
