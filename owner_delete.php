<?php
/**
 * owner_delete.php
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$id = $_GET['id'] ?? '';
if (!ctype_digit((string)$id)) {
    flash_set('error', 'Invalid owner id.');
    redirect('owners.php');
}
$id = (int)$id;

$stmt = $pdo->prepare(
    'SELECT o.*, (SELECT COUNT(*) FROM properties p WHERE p.owner_id = o.owner_id) AS properties
     FROM owners o WHERE o.owner_id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$owner = $stmt->fetch();
if (!$owner) {
    flash_set('error', 'Owner not found.');
    redirect('owners.php');
}

$blocked = ((int)$owner['properties'] > 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Invalid form submission.');
        redirect('owner_delete.php?id=' . $id);
    }
    if ($blocked) {
        flash_set('error', 'Cannot delete: owner still has properties.');
        redirect('owner_delete.php?id=' . $id);
    }
    try {
        $stmt = $pdo->prepare('DELETE FROM owners WHERE owner_id = :id');
        $stmt->execute([':id' => $id]);
        flash_set('success', 'Owner ' . $owner['name'] . ' deleted.');
        redirect('owners.php');
    } catch (PDOException $ex) {
        flash_set('error', 'Could not delete owner: ' . $ex->getMessage());
        redirect('owner_delete.php?id=' . $id);
    }
}

$page_title = 'Delete owner';
$active_nav = 'owners';
require_once __DIR__ . '/includes/header.php';
?>
<a href="owners.php" class="back-link">&larr; Back to owners</a>
<div class="card card-pad" style="max-width:560px;">
  <h2 style="margin-bottom:8px;">Delete owner</h2>
  <ul class="summary-list" style="margin: 12px 0;">
    <li><strong><?= e($owner['name']) ?></strong></li>
    <li>Phone: <?= e($owner['phone'] ?: '—') ?> &middot; Email: <?= e($owner['email'] ?: '—') ?></li>
    <li>Properties: <?= (int)$owner['properties'] ?></li>
  </ul>
  <?php if ($blocked): ?>
    <div class="flash flash-error">
      This owner still owns <?= (int)$owner['properties'] ?> property/properties.
      Reassign or remove them first.
    </div>
    <div class="form-actions"><a href="owners.php" class="btn btn-ghost">Back</a></div>
  <?php else: ?>
    <div class="flash flash-error">This action cannot be undone.</div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-actions">
        <button type="submit" class="btn btn-danger">Yes, delete this owner</button>
        <a href="owners.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
