<?php
/**
 * buyer_delete.php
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

$stmt = $pdo->prepare(
    'SELECT b.*, (SELECT COUNT(*) FROM inquiries i WHERE i.buyer_id = b.buyer_id) AS inquiries
     FROM buyers b WHERE b.buyer_id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$buyer = $stmt->fetch();
if (!$buyer) {
    flash_set('error', 'Buyer not found.');
    redirect('buyers.php');
}

$blocked = ((int)$buyer['inquiries'] > 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Invalid form submission.');
        redirect('buyer_delete.php?id=' . $id);
    }
    if ($blocked) {
        flash_set('error', 'Cannot delete: this buyer still has viewings.');
        redirect('buyer_delete.php?id=' . $id);
    }
    try {
        $stmt = $pdo->prepare('DELETE FROM buyers WHERE buyer_id = :id');
        $stmt->execute([':id' => $id]);
        flash_set('success', 'Buyer ' . $buyer['buyer_code'] . ' deleted.');
        redirect('buyers.php');
    } catch (PDOException $ex) {
        flash_set('error', 'Could not delete buyer: ' . $ex->getMessage());
        redirect('buyer_delete.php?id=' . $id);
    }
}

$page_title = 'Delete buyer';
$active_nav = 'buyers';
require_once __DIR__ . '/includes/header.php';
?>
<a href="buyers.php" class="back-link">&larr; Back to buyers</a>
<div class="card card-pad" style="max-width:560px;">
  <h2 style="margin-bottom:8px;">Delete buyer</h2>
  <ul class="summary-list" style="margin: 12px 0;">
    <li><strong><?= e($buyer['buyer_code']) ?></strong> &middot; <?= e($buyer['name']) ?></li>
    <li>Phone: <?= e($buyer['phone'] ?: '—') ?> &middot; Email: <?= e($buyer['email'] ?: '—') ?></li>
    <li>Inquiries: <?= (int)$buyer['inquiries'] ?></li>
  </ul>
  <?php if ($blocked): ?>
    <div class="flash flash-error">
      This buyer has <?= (int)$buyer['inquiries'] ?> viewing(s). Remove them first.
    </div>
    <div class="form-actions"><a href="buyers.php" class="btn btn-ghost">Back</a></div>
  <?php else: ?>
    <div class="flash flash-error">This action cannot be undone.</div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-actions">
        <button type="submit" class="btn btn-danger">Yes, delete this buyer</button>
        <a href="buyers.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
