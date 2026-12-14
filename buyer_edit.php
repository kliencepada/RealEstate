<?php
/**
 * buyer_edit.php
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$id = $_GET['id'] ?? '';
if (!ctype_digit((string)$id)) {
    flash_set('error', 'Invalid buyer id.');
    redirect('buyers.php');
}
$id = (int)$id;

$stmt = $pdo->prepare('SELECT * FROM buyers WHERE buyer_id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$buyer = $stmt->fetch();
if (!$buyer) {
    flash_set('error', 'Buyer not found.');
    redirect('buyers.php');
}

$errors = [];
$form = [
    'buyer_code' => $buyer['buyer_code'],
    'name'       => $buyer['name'],
    'phone'      => $buyer['phone'] ?? '',
    'email'      => $buyer['email'] ?? '',
];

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
            $chk = $pdo->prepare('SELECT 1 FROM buyers WHERE buyer_code = :c AND buyer_id <> :id LIMIT 1');
            $chk->execute([':c' => $form['buyer_code'], ':id' => $id]);
            if ($chk->fetch()) $errors[] = 'Buyer code already used.';
        }
        if (!$errors) {
            $stmt = $pdo->prepare(
                'UPDATE buyers
                    SET buyer_code = :c, name = :n, phone = :p, email = :e
                  WHERE buyer_id = :id'
            );
            if ($stmt->execute([
                ':c'  => $form['buyer_code'],
                ':n'  => $form['name'],
                ':p'  => $form['phone'] ?: null,
                ':e'  => $form['email'] ?: null,
                ':id' => $id,
            ])) {
                flash_set('success', 'Buyer ' . $form['buyer_code'] . ' updated.');
                redirect('buyers.php');
            }
            $errors[] = 'Update failed.';
        }
    }
}

$page_title = 'Edit Buyer';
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
      <button type="submit" class="btn btn-primary">Save changes</button>
      <a href="buyers.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
