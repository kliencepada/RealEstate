<?php
/**
 * owners.php
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT o.*,
                (SELECT COUNT(*) FROM properties p WHERE p.owner_id = o.owner_id) AS properties
         FROM owners o
         WHERE o.name LIKE :q OR o.phone LIKE :q2 OR o.email LIKE :q3
         ORDER BY o.name'
    );
    $like = '%' . $search . '%';
    $stmt->execute([':q' => $like, ':q2' => $like, ':q3' => $like]);
} else {
    $stmt = $pdo->query(
        'SELECT o.*,
                (SELECT COUNT(*) FROM properties p WHERE p.owner_id = o.owner_id) AS properties
         FROM owners o
         ORDER BY o.name'
    );
}
$owners = $stmt->fetchAll();

$page_title = 'Owners';
$active_nav = 'owners';
require_once __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
  <form method="get" style="display:flex; gap:8px; flex:1; min-width:240px;">
    <input class="search" type="text" name="q" placeholder="Search owner name, phone or email..."
           value="<?= e($search) ?>">
    <button type="submit" class="btn btn-outline btn-sm">Search</button>
    <a href="owners.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>
  <a href="owner_add.php" class="btn btn-primary btn-sm">+ New Owner</a>
</div>
<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>ID</th><th>Name</th><th>Phone</th><th>Email</th>
          <th class="text-center">Properties</th><th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$owners): ?>
        <tr><td colspan="6" class="empty-state">No owners found.</td></tr>
      <?php else: foreach ($owners as $o): ?>
        <tr>
          <td>OWN-<?= (int)$o['owner_id'] ?></td>
          <td><?= e($o['name']) ?></td>
          <td><?= e($o['phone'] ?: '—') ?></td>
          <td><?= e($o['email'] ?: '—') ?></td>
          <td class="text-center"><?= (int)$o['properties'] ?></td>
          <td class="actions-cell text-right">
            <a href="owner_edit.php?id=<?= (int)$o['owner_id'] ?>" class="btn btn-outline btn-sm">Edit</a>
            <a href="owner_delete.php?id=<?= (int)$o['owner_id'] ?>" class="btn btn-danger btn-sm"
               data-confirm="Delete owner <?= e($o['name']) ?>?">Delete</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
