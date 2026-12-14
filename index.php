<?php
/**
 * index.php
 * ---------------------------------------------------------------------------
 * Main dashboard. Requires login.
 * Shows KPI tiles + recent inquiries + active properties summary.
 * ---------------------------------------------------------------------------
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

// ---- KPI counts (each via a prepared statement / safe query) ----
$counts = [
    'properties' => (int)$pdo->query('SELECT COUNT(*) FROM properties')->fetchColumn(),
    'active'     => (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE status='Active'")->fetchColumn(),
    'buyers'     => (int)$pdo->query('SELECT COUNT(*) FROM buyers')->fetchColumn(),
    'inquiries'  => (int)$pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn(),
];

// ---- Recent inquiries (join through the v_inquiry_report view) ----
$stmt = $pdo->query('SELECT * FROM v_inquiry_report ORDER BY `Viewing Date` DESC LIMIT 6');
$recent = $stmt->fetchAll();

// ---- Active properties with inquiry counts ----
$stmt = $pdo->query(
    "SELECT p.property_code, p.address, p.type, p.asking_price,
            COUNT(i.inquiry_id) AS inquiries
     FROM properties p
     LEFT JOIN inquiries i ON i.property_id = p.property_id
     WHERE p.status = 'Active'
     GROUP BY p.property_id
     ORDER BY inquiries DESC, p.property_code
     LIMIT 5"
);
$hotProps = $stmt->fetchAll();

$page_title = 'Dashboard';
$active_nav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>
<div class="grid grid-stats" style="margin-bottom: 20px;">
  <div class="stat">
    <div class="label">Total Properties</div>
    <div class="value"><?= $counts['properties'] ?></div>
    <div class="delta"><?= $counts['active'] ?> active</div>
  </div>
  <div class="stat">
    <div class="label">Registered Buyers</div>
    <div class="value"><?= $counts['buyers'] ?></div>
    <div class="delta">across all properties</div>
  </div>
  <div class="stat">
    <div class="label">Viewing Inquiries</div>
    <div class="value"><?= $counts['inquiries'] ?></div>
    <div class="delta">scheduled / completed / cancelled</div>
  </div>
  <div class="stat">
    <div class="label">Agents</div>
    <div class="value"><?= (int)$pdo->query('SELECT COUNT(*) FROM agents')->fetchColumn() ?></div>
    <div class="delta">broker network</div>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-header">
      <h2>Recent viewings</h2>
      <a href="inquiries.php" class="btn btn-outline btn-sm">View all</a>
    </div>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>Inquiry</th><th>Buyer</th><th>Property</th>
            <th>Date</th><th class="text-right">Status</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$recent): ?>
          <tr><td colspan="5" class="empty-state">No inquiries yet.</td></tr>
        <?php else: foreach ($recent as $r): ?>
          <tr>
            <td><?= e($r['Inquiry ID']) ?></td>
            <td><?= e($r['Buyer Name']) ?></td>
            <td><?= e($r['Property ID']) ?> &middot; <?= e($r['Property Address']) ?></td>
            <td><?= format_date($r['Viewing Date']) ?></td>
            <td class="text-right">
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

  <div class="card">
    <div class="card-header">
      <h2>Hot properties</h2>
      <a href="properties.php" class="btn btn-outline btn-sm">View all</a>
    </div>
    <div class="card-pad">
          <?php if (!$hotProps): ?>
            <p class="muted">No active properties.</p>
          <?php else: ?>
          <ul class="summary-list">
            <?php foreach ($hotProps as $p): ?>
              <li>
                <strong><?= e($p['property_code']) ?></strong> &middot;
                <?= e($p['address']) ?>
                <span class="muted">(<?= (int)$p['inquiries'] ?> inquiries)</span>
                <span class="muted" style="float:right"><?= format_money($p['asking_price']) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>
  </div>
</div>

<div class="card" style="margin-top: 18px;">
  <div class="card-header">
    <h2>Business rules in effect</h2>
  </div>
  <div class="card-pad">
    <ul class="summary-list">
      <li><strong>BR1</strong> &mdash; Every property has a unique code, address, type, owner and asking price.</li>
      <li><strong>BR2</strong> &mdash; Every buyer has a unique buyer id and may inquire on many properties.</li>
      <li><strong>BR3</strong> &mdash; A property may receive inquiries/viewings from many buyers.</li>
      <li><strong>BR4</strong> &mdash; Each viewing records one property, one buyer, one agent, a date and a status.</li>
      <li><strong>BR5</strong> &mdash; Properties marked <em>Sold</em> or <em>Withdrawn</em> cannot receive new viewings (enforced by a MySQL trigger).</li>
    </ul>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
