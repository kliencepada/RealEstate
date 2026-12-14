<?php
/**
 * buyer_add.php
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$errors = [];
$form = ['buyer_code' => '', 'name' => '', 'phone' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $form['buyer_code'] = trim($_POST['buyer_code'] ?? '');
        $form['name']       = trim($_POST['name']       ?? '');
        $form['phone']      = trim($_POST['phone']      ?? '');
        $form['email']      = trim($_POST['email']      ?? '');

        if ($form['buyer_code'] === '') $errors[] = 'Buyer code is required.';
        if ($form['name'] === '')       $errors[] = 'Name is required.';
        if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL))
            $errors[] = 'Email is not valid.';

        if (!$errors) {
            $chk = $pdo->prepare('SELECT 1 FROM buyers WHERE buyer_code = :c LIMIT 1');
            $chk->execute([':c' => $form['buyer_code']]);
            if ($chk->fetch()) $errors[] = 'Buyer code already exists.';
        }
        if (!$errors) {
            $stmt = $pdo->prepare(
                'INSERT INTO buyers (buyer_code, name, phone, email)
                 VALUES (:c, :n, :p, :e)'
            );
            if ($stmt->execute([
                ':c' => $form['buyer_code'],
                ':n' => $form['name'],
                ':p' => $form['phone'] ?: null,
                ':e' => $form['email'] ?: null,
            ])) {
                flash_set('success', 'Buyer ' . $form['buyer_code'] . ' created.');
                redirect('buyers.php');
            }
            $errors[] = 'Insert failed.';
        }
    }
}

$page_title = 'New Buyer';
$active_nav = 'buyers';
require_once __DIR__ . '/includes/header.php';
?>
<a href="buyers.php" class="back-link">&larr; Back to buyers</a>
<div class="card card-pad">
  <form method="post" class="form" data-validate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group">
        <label for="buyer_code">Buyer Code *</label>
        <input class="form-control" id="buyer_code" name="buyer_code" maxlength="20"
               value="<?= e($form['buyer_code']) ?>" required>
        <span class="hint">e.g. B-05 (unique)</span>
      </div>
      <div class="form-group">
        <label for="name">Full Name *</label>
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
      <button type="submit" class="btn btn-primary">Save buyer</button>
      <a href="buyers.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
