<?php
/**
 * report.php
 * ---------------------------------------------------------------------------
 * Renders the v_inquiry_report view -- the denormalized inquiry report
 * that mirrors the original spreadsheet provided in the assignment.
 *
 * Columns:
 *   Inquiry ID, Buyer ID, Buyer Name, Phone, Property ID, Property Address,
 *   Type, Asking Price, Agent ID, Agent Name, Viewing Date, Viewing Status
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$rows = $pdo->query('SELECT * FROM v_inquiry_report ORDER BY `Inquiry ID`')->fetchAll();

$page_title = 'Inquiry Report (v_inquiry_report)';
$active_nav = 'report';
require_once __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2>Denormalized inquiry report</h2>
    <span class="muted"><?= count($rows) ?> row(s)</span>
  </div>
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>Inquiry ID</th>
          <th>Buyer ID</th>
          <th>Buyer Name</th>
          <th>Phone</th>
          <th>Property ID</th>
          <th>Property Address</th>
          <th>Type</th>
          <th class="text-right">Asking Price</th>
          <th>Agent ID</th>
          <th>Agent Name</th>
          <th>Viewing Date</th>
          <th>Viewing Status</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="12" class="empty-state">No rows.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= e($r['Inquiry ID']) ?></strong></td>
          <td><?= e($r['Buyer ID']) ?></td>
          <td><?= e($r['Buyer Name']) ?></td>
          <td><?= e($r['Phone'] ?: '—') ?></td>
          <td><?= e($r['Property ID']) ?></td>
          <td><?= e($r['Property Address']) ?></td>
          <td><?= e($r['Type']) ?></td>
          <td class="text-right"><?= format_money($r['Asking Price']) ?></td>
          <td>AGT-<?= (int)$r['Agent ID'] ?></td>
          <td><?= e($r['Agent Name']) ?></td>
          <td><?= format_date($r['Viewing Date']) ?></td>
          <td>
            <span class="badge badge-<?= strtolower(e($r['Viewing Status'])) ?>">
              <?= e($r['Viewing Status']) ?>
            </span>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="note">
  This view is defined in <code>realstate_schema.sql</code> as
  <code>CREATE VIEW v_inquiry_report AS ...</code> joining
  <code>inquiries</code>, <code>properties</code>, <code>buyers</code> and
  <code>agents</code>. It is the 3NF-normalized equivalent of the original
  denormalized spreadsheet.
</p>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
