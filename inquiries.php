<?php
/**
 * inquiries.php
 * ---------------------------------------------------------------------------
 * List all viewing inquiries with filter by status.
 * Renders the denormalized view v_inquiry_report (mirror of the original
 * Excel sheet) joined across properties, buyers, agents.
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$status = trim($_GET['status'] ?? '');
$valid_statuses = ['Scheduled','Completed','Cancelled','Rescheduled'];

if ($status !== '' && in_array($status, $valid_statuses, true)) {
    // The view columns are aliased with spaces; quote them in SQL.
    $sql = "SELECT * FROM v_inquiry_report WHERE `Viewing Status` = :s ORDER BY `Viewing Date` DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':s' => $status]);
} else {
    $sql = "SELECT * FROM v_inquiry_report ORDER BY `Viewing Date` DESC";
    $stmt = $pdo->query($sql);
}
$rows = $stmt->fetchAll();

$page_title = 'Viewings / Inquiries';
$active_nav = 'inquiries';
require_once __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
  <form method="get" style="display:flex; gap:8px; align-items:center;">
    <label class="muted" for="status" style="font-weight:600;">Status:</label>
    <select class="form-control" name="status" id="status" onchange="this.form.submit()" style="width:auto;">
      <option value="">All</option>
      <?php foreach ($valid_statuses as $s): ?>
        <option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
    <a href="inquiries.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>
  <a href="inquiry_add.php" class="btn btn-primary btn-sm">+ New Viewing</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>Inquiry</th><th>Buyer</th><th>Phone</th>
          <th>Property</th><th>Type</th>
          <th class="text-right">Asking</th>
          <th>Agent</th><th>Date</th><th>Status</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="10" class="empty-state">No inquiries found.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= e($r['Inquiry ID']) ?></strong></td>
          <td><?= e($r['Buyer Name']) ?><br><small class="muted"><?= e($r['Buyer ID']) ?></small></td>
          <td><?= e($r['Phone'] ?: '—') ?></td>
          <td><?= e($r['Property Address']) ?><br><small class="muted"><?= e($r['Property ID']) ?></small></td>
          <td><?= e($r['Type']) ?></td>
          <td class="text-right"><?= format_money($r['Asking Price']) ?></td>
          <td><?= e($r['Agent Name']) ?></td>
          <td><?= format_date($r['Viewing Date']) ?></td>
          <td>
            <span class="badge badge-<?= strtolower(e($r['Viewing Status'])) ?>">
              <?= e($r['Viewing Status']) ?>
            </span>
          </td>
          <td class="actions-cell text-right">
            <a href="inquiry_edit.php?id=<?= urlencode($r['Inquiry ID']) ?>" class="btn btn-outline btn-sm">Edit</a>
            <a href="inquiry_delete.php?id=<?= urlencode($r['Inquiry ID']) ?>" class="btn btn-danger btn-sm"
               data-confirm="Delete inquiry <?= e($r['Inquiry ID']) ?>?">Delete</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
