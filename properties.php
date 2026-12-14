<?php
/**
 * properties.php
 * ---------------------------------------------------------------------------
 * List all properties with search + status filter.
 * ---------------------------------------------------------------------------
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$search = trim($_GET['q']   ?? '');
$status = trim($_GET['status'] ?? '');

$sql = "SELECT p.*, o.name AS owner_name, a.name AS agent_name,
               (SELECT COUNT(*) FROM inquiries i WHERE i.property_id = p.property_id) AS inquiries
        FROM properties p
        JOIN owners o ON o.owner_id = p.owner_id
        JOIN agents a ON a.agent_id = p.agent_id";

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(p.property_code LIKE :q OR p.address LIKE :q2 OR p.type LIKE :q3)';
    $params[':q']  = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}
if ($status !== '' && in_array($status, ['Active','Sold','Withdrawn'], true)) {
    $where[]  = 'p.status = :s';
    $params[':s'] = $status;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.property_code';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll();

$page_title = 'Properties';
$active_nav = 'properties';
require_once __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
  <form method="get" style="display:flex; gap:8px; flex:1; min-width:300px;">
    <input class="search" type="text" name="q" placeholder="Search code, address or type..."
           value="<?= e($search) ?>">
    <select class="form-control" name="status" style="width:auto;">
      <option value="">All statuses</option>
      <option value="Active"    <?= $status==='Active'?'selected':'' ?>>Active</option>
      <option value="Sold"      <?= $status==='Sold'?'selected':'' ?>>Sold</option>
      <option value="Withdrawn" <?= $status==='Withdrawn'?'selected':'' ?>>Withdrawn</option>
    </select>
    <button type="submit" class="btn btn-outline btn-sm">Filter</button>
    <a href="properties.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>
  <a href="property_add.php" class="btn btn-primary btn-sm">+ New Property</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>Code</th><th>Address</th><th>Type</th>
          <th class="text-right">Asking Price</th>
          <th>Owner</th><th>Agent</th>
          <th>Status</th><th class="text-center">Inquiries</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$properties): ?>
        <tr><td colspan="9" class="empty-state">No properties found.</td></tr>
      <?php else: foreach ($properties as $p): ?>
        <tr>
          <td><strong><?= e($p['property_code']) ?></strong></td>
          <td><?= e($p['address']) ?></td>
          <td><?= e($p['type']) ?></td>
          <td class="text-right"><?= format_money($p['asking_price']) ?></td>
          <td><?= e($p['owner_name']) ?></td>
          <td><?= e($p['agent_name']) ?></td>
          <td>
            <span class="badge badge-<?= strtolower(e($p['status'])) ?>"><?= e($p['status']) ?></span>
          </td>
          <td class="text-center"><?= (int)$p['inquiries'] ?></td>
          <td class="actions-cell text-right">
            <a href="property_edit.php?id=<?= (int)$p['property_id'] ?>" class="btn btn-outline btn-sm">Edit</a>
            <a href="property_delete.php?id=<?= (int)$p['property_id'] ?>"
               class="btn btn-danger btn-sm"
               data-confirm="Delete property <?= e($p['property_code']) ?>? This cannot be undone.">Delete</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
