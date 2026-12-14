<?php
/**
 * agent_edit.php
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$id = $_GET['id'] ?? '';
if (!ctype_digit((string)$id)) {
    flash_set('error', 'Invalid agent id.');
    redirect('agents.php');
}
$id = (int)$id;

$stmt = $pdo->prepare('SELECT * FROM agents WHERE agent_id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$agent = $stmt->fetch();
if (!$agent) {
    flash_set('error', 'Agent not found.');
    redirect('agents.php');
}

$errors = [];
$form = [
    'name'  => $agent['name'],
    'phone' => $agent['phone'] ?? '',
    'email' => $agent['email'] ?? '',
];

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
                'UPDATE agents SET name = :n, phone = :p, email = :e WHERE agent_id = :id'
            );
            if ($stmt->execute([
                ':n'  => $form['name'],
                ':p'  => $form['phone'] ?: null,
                ':e'  => $form['email'] ?: null,
                ':id' => $id,
            ])) {
                flash_set('success', 'Agent ' . $form['name'] . ' updated.');
                redirect('agents.php');
            }
            $errors[] = 'Update failed.';
        }
    }
}

$page_title = 'Edit Agent';
$active_nav = 'agents';
require_once __DIR__ . '/includes/header.php';
?>
<a href="agents.php" class="back-link">&larr; Back to agents</a>
<div class="card card-pad">
  <form method="post" class="form" data-validate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group full">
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
      <a href="agents.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
