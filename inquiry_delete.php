<?php
/**
 * inquiry_delete.php
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$code = $_GET['id'] ?? '';
if ($code === '') {
    flash_set('error', 'Inquiry code is missing.');
    redirect('inquiries.php');
}

$stmt = $pdo->prepare(
    'SELECT i.*, p.property_code, p.address, b.name AS buyer_name, a.name AS agent_name
     FROM inquiries i
     JOIN properties p ON p.property_id = i.property_id
     JOIN buyers     b ON b.buyer_id    = i.buyer_id
     JOIN agents     a ON a.agent_id    = i.agent_id
     WHERE i.inquiry_code = :c LIMIT 1'
);
$stmt->execute([':c' => $code]);
$inquiry = $stmt->fetch();
if (!$inquiry) {
    flash_set('error', 'Inquiry not found.');
    redirect('inquiries.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Invalid form submission.');
        redirect('inquiry_delete.php?id=' . urlencode($code));
    }
    try {
        $stmt = $pdo->prepare('DELETE FROM inquiries WHERE inquiry_code = :c');
        $stmt->execute([':c' => $code]);
        flash_set('success', 'Inquiry ' . $code . ' deleted.');
        redirect('inquiries.php');
    } catch (PDOException $ex) {
        flash_set('error', 'Could not delete inquiry: ' . $ex->getMessage());
        redirect('inquiry_delete.php?id=' . urlencode($code));
    }
}

$page_title = 'Delete inquiry';
$active_nav = 'inquiries';
require_once __DIR__ . '/includes/header.php';
?>
<a href="inquiries.php" class="back-link">&larr; Back to inquiries</a>
<div class="card card-pad" style="max-width:560px;">
  <h2 style="margin-bottom:8px;">Delete inquiry</h2>
  <ul class="summary-list" style="margin: 12px 0;">
    <li><strong><?= e($inquiry['inquiry_code']) ?></strong></li>
    <li>Property: <?= e($inquiry['property_code']) ?> &middot; <?= e($inquiry['address']) ?></li>
    <li>Buyer: <?= e($inquiry['buyer_name']) ?> &middot; Agent: <?= e($inquiry['agent_name']) ?></li>
    <li>Date: <?= format_date($inquiry['viewing_date']) ?> &middot; Status: <?= e($inquiry['viewing_status']) ?></li>
  </ul>
  <div class="flash flash-error">This action cannot be undone.</div>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-actions">
      <button type="submit" class="btn btn-danger">Yes, delete this inquiry</button>
      <a href="inquiries.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
