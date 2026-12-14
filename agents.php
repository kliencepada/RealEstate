<?php
/**
 * agents.php
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT a.*,
                (SELECT COUNT(*) FROM properties  p WHERE p.agent_id = a.agent_id) AS properties,
                (SELECT COUNT(*) FROM inquiries i WHERE i.agent_id = a.agent_id)    AS inquiries
         FROM agents a
         WHERE a.name LIKE :q OR a.phone LIKE :q2 OR a.email LIKE :q3
         ORDER BY a.name'
    );
    $like = '%' . $search . '%';
    $stmt->execute([':q' => $like, ':q2' => $like, ':q3' => $like]);
} else {
    $stmt = $pdo->query(
        'SELECT a.*,
                (SELECT COUNT(*) FROM properties  p WHERE p.agent_id = a.agent_id) AS properties,
                (SELECT COUNT(*) FROM inquiries i WHERE i.agent_id = a.agent_id)    AS inquiries
         FROM agents a
         ORDER BY a.name'
    );
}
$agents = $stmt->fetchAll();

$page_title = 'Agents';
$active_nav = 'agents';
require_once __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
  <form method="get" style="display:flex; gap:8px; flex:1; min-width:240px;">
    <input class="search" type="text" name="q" placeholder="Search name, phone or email..."
           value="<?= e($search) ?>">
    <button type="submit" class="btn btn-outline btn-sm">Search</button>
    <a href="agents.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>
  <a href="agent_add.php" class="btn btn-primary btn-sm">+ New Agent</a>
</div>
<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>ID</th><th>Name</th><th>Phone</th><th>Email</th>
          <th class="text-center">Properties</th>
          <th class="text-center">Viewings</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$agents): ?>
        <tr><td colspan="7" class="empty-state">No agents found.</td></tr>
      <?php else: foreach ($agents as $a): ?>
        <tr>
          <td>AGT-<?= (int)$a['agent_id'] ?></td>
          <td><?= e($a['name']) ?></td>
          <td><?= e($a['phone'] ?: '—') ?></td>
          <td><?= e($a['email'] ?: '—') ?></td>
          <td class="text-center"><?= (int)$a['properties'] ?></td>
          <td class="text-center"><?= (int)$a['inquiries'] ?></td>
          <td class="actions-cell text-right">
            <a href="agent_edit.php?id=<?= (int)$a['agent_id'] ?>" class="btn btn-outline btn-sm">Edit</a>
            <a href="agent_delete.php?id=<?= (int)$a['agent_id'] ?>" class="btn btn-danger btn-sm"
               data-confirm="Delete agent <?= e($a['name']) ?>?">Delete</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
