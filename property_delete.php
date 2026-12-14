<?php
/**
 * property_delete.php
 * ---------------------------------------------------------------------------
 * Delete a property via a prepared statement.
 * GET  ?id=  -> shows a confirmation page.
 * POST        -> actually deletes (after CSRF check).
 *
 * NOTE: the FKs are RESTRICT, so a property that has inquiries cannot be
 *       deleted directly. We catch the PDO exception and inform the user.
 * ---------------------------------------------------------------------------
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$id = $_GET['id'] ?? '';
if (!ctype_digit((string)$id)) {
    flash_set('error', 'Invalid property id.');
    redirect('properties.php');
}
$id = (int)$id;

$stmt = $pdo->prepare(
    'SELECT p.*, o.name AS owner_name, a.name AS agent_name,
            (SELECT COUNT(*) FROM inquiries i WHERE i.property_id = p.property_id) AS inquiries
     FROM properties p
     JOIN owners o ON o.owner_id = p.owner_id
     JOIN agents a ON a.agent_id = p.agent_id
     WHERE p.property_id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$property = $stmt->fetch();

if (!$property) {
    flash_set('error', 'Property not found.');
    redirect('properties.php');
}

$blocked = ((int)$property['inquiries'] > 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Invalid form submission.');
        redirect('property_delete.php?id=' . $id);
    }
    if ($blocked) {
        flash_set('error', 'Cannot delete: this property still has viewings. Remove them first.');
        redirect('property_delete.php?id=' . $id);
    }

    try {
        $stmt = $pdo->prepare('DELETE FROM properties WHERE property_id = :id');
        $stmt->execute([':id' => $id]);
        flash_set('success', 'Property ' . $property['property_code'] . ' deleted.');
        redirect('properties.php');
    } catch (PDOException $ex) {
        flash_set('error', 'Could not delete property (foreign-key constraint): ' . $ex->getMessage());
        redirect('property_delete.php?id=' . $id);
    }
}

$page_title = 'Delete property';
$active_nav = 'properties';
require_once __DIR__ . '/includes/header.php';
?>
<a href="properties.php" class="back-link">&larr; Back to properties</a>

<div class="card card-pad" style="max-width:560px;">
  <h2 style="margin-bottom:8px;">Delete property</h2>
  <p>You are about to delete:</p>
  <ul class="summary-list" style="margin: 12px 0;">
    <li><strong><?= e($property['property_code']) ?></strong> &middot; <?= e($property['address']) ?></li>
    <li>Type: <?= e($property['type']) ?> &middot; Price: <?= format_money($property['asking_price']) ?></li>
    <li>Owner: <?= e($property['owner_name']) ?> &middot; Agent: <?= e($property['agent_name']) ?></li>
    <li>Status: <?= e($property['status']) ?> &middot; Inquiries: <?= (int)$property['inquiries'] ?></li>
  </ul>

  <?php if ($blocked): ?>
    <div class="flash flash-error">
      This property has <?= (int)$property['inquiries'] ?> viewing(s). Remove them
      from the <a href="inquiries.php">Inquiries</a> page first.
    </div>
    <div class="form-actions">
      <a href="properties.php" class="btn btn-ghost">Back</a>
    </div>
  <?php else: ?>
    <div class="flash flash-error">This action cannot be undone.</div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-actions">
        <button type="submit" class="btn btn-danger">Yes, delete this property</button>
        <a href="properties.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
