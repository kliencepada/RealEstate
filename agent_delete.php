<?php
/**
 * agent_delete.php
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

$stmt = $pdo->prepare(
    'SELECT a.*,
            (SELECT COUNT(*) FROM properties  p WHERE p.agent_id = a.agent_id) AS properties,
            (SELECT COUNT(*) FROM inquiries i WHERE i.agent_id = a.agent_id)    AS inquiries
     FROM agents a WHERE a.agent_id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$agent = $stmt->fetch();
if (!$agent) {
    flash_set('error', 'Agent not found.');
    redirect('agents.php');
}

$blocked = ((int)$agent['properties'] > 0 || (int)$agent['inquiries'] > 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash_set('error', 'Invalid form submission.');
        redirect('agent_delete.php?id=' . $id);
    }
    if ($blocked) {
        flash_set('error', 'Cannot delete: agent still has properties or viewings.');
        redirect('agent_delete.php?id=' . $id);
    }
    try {
        $stmt = $pdo->prepare('DELETE FROM agents WHERE agent_id = :id');
        $stmt->execute([':id' => $id]);
        flash_set('success', 'Agent ' . $agent['name'] . ' deleted.');
        redirect('agents.php');
    } catch (PDOException $ex) {
        flash_set('error', 'Could not delete agent: ' . $ex->getMessage());
        redirect('agent_delete.php?id=' . $id);
    }
}

$page_title = 'Delete agent';
$active_nav = 'agents';
require_once __DIR__ . '/includes/header.php';
?>
<a href="agents.php" class="back-link">&larr; Back to agents</a>
<div class="card card-pad" style="max-width:560px;">
  <h2 style="margin-bottom:8px;">Delete agent</h2>
  <ul class="summary-list" style="margin: 12px 0;">
    <li><strong><?= e($agent['name']) ?></strong></li>
    <li>Phone: <?= e($agent['phone'] ?: '—') ?> &middot; Email: <?= e($agent['email'] ?: '—') ?></li>
    <li>Properties: <?= (int)$agent['properties'] ?> &middot; Viewings: <?= (int)$agent['inquiries'] ?></li>
  </ul>
  <?php if ($blocked): ?>
    <div class="flash flash-error">
      This agent still has <?= (int)$agent['properties'] ?> property/properties and
      <?= (int)$agent['inquiries'] ?> viewing(s). Reassign them first.
    </div>
    <div class="form-actions"><a href="agents.php" class="btn btn-ghost">Back</a></div>
  <?php else: ?>
    <div class="flash flash-error">This action cannot be undone.</div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-actions">
        <button type="submit" class="btn btn-danger">Yes, delete this agent</button>
        <a href="agents.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
