<?php
/**
 * buyers.php
 * ---------------------------------------------------------------------------
 * List buyers with optional search.
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT b.*,
                (SELECT COUNT(*) FROM inquiries i WHERE i.buyer_id = b.buyer_id) AS inquiries
         FROM buyers b
         WHERE b.buyer_code LIKE :q OR b.name LIKE :q2 OR b.phone LIKE :q3 OR b.email LIKE :q4
         ORDER BY b.buyer_code'
    );
    $like = '%' . $search . '%';
    $stmt->execute([':q' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like]);
} else {
    $stmt = $pdo->query(
        'SELECT b.*,
                (SELECT COUNT(*) FROM inquiries i WHERE i.buyer_id = b.buyer_id) AS inquiries
         FROM buyers b
         ORDER BY b.buyer_code'
    );
}
$buyers = $stmt->fetchAll();

$page_title = 'Buyers';
$active_nav = 'buyers';
require_once __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
  <form method="get" style="display:flex; gap:8px; flex:1; min-width:240px;">
    <input class="search" type="text" name="q" placeholder="Search buyer code, name, phone or email..."
           value="<?= e($search) ?>">
    <button type="submit" class="btn btn-outline btn-sm">Search</button>
    <a href="buyers.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>
  <a href="buyer_add.php" class="btn btn-primary btn-sm">+ New Buyer</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>Code</th><th>Name</th><th>Phone</th><th>Email</th>
          <th class="text-center">Inquiries</th><th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$buyers): ?>
        <tr><td colspan="6" class="empty-state">No buyers found.</td></tr>
      <?php else: foreach ($buyers as $b): ?>
        <tr>
          <td><strong><?= e($b['buyer_code']) ?></strong></td>
          <td><?= e($b['name']) ?></td>
          <td><?= e($b['phone'] ?: '—') ?></td>
          <td><?= e($b['email'] ?: '—') ?></td>
          <td class="text-center"><?= (int)$b['inquiries'] ?></td>
          <td class="actions-cell text-right">
            <a href="buyer_edit.php?id=<?= (int)$b['buyer_id'] ?>" class="btn btn-outline btn-sm">Edit</a>
            <a href="buyer_delete.php?id=<?= (int)$b['buyer_id'] ?>" class="btn btn-danger btn-sm"
               data-confirm="Delete buyer <?= e($b['buyer_code']) ?>?">Delete</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
