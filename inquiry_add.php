<?php
/**
 * inquiry_add.php
 * ---------------------------------------------------------------------------
 * Create a new viewing/inquiry.
 *
 * Demonstrates BR5 at the application layer:
 *   - the property dropdown excludes Sold/Withdrawn properties.
 *   - we still wrap the INSERT in try/catch because the database trigger
 *     trg_inquiry_before_insert is the authoritative enforcer of BR5.
 *     If the property becomes Sold between page load and submit, the
 *     trigger will raise SQLSTATE '45000' and we show a friendly message.
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

// Active properties only -- BR5 application-side filter.
$properties = $pdo->query(
    "SELECT property_id, property_code, address, type
     FROM properties
     WHERE status = 'Active'
     ORDER BY property_code"
)->fetchAll();

$buyers = $pdo->query('SELECT buyer_id, buyer_code, name FROM buyers ORDER BY name')->fetchAll();
$agents = $pdo->query('SELECT agent_id, name FROM agents ORDER BY name')->fetchAll();

$statuses = ['Scheduled','Completed','Cancelled','Rescheduled'];

$errors = [];
$form = [
    'inquiry_code'   => '',
    'property_id'    => '',
    'buyer_id'       => '',
    'agent_id'       => '',
    'viewing_date'   => date('Y-m-d'),
    'viewing_status' => 'Scheduled',
    'notes'          => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $form['inquiry_code']   = trim($_POST['inquiry_code']   ?? '');
        $form['property_id']    = $_POST['property_id']         ?? '';
        $form['buyer_id']       = $_POST['buyer_id']            ?? '';
        $form['agent_id']       = $_POST['agent_id']            ?? '';
        $form['viewing_date']   = trim($_POST['viewing_date']   ?? '');
        $form['viewing_status'] = trim($_POST['viewing_status'] ?? 'Scheduled');
        $form['notes']          = trim($_POST['notes']          ?? '');

        if ($form['inquiry_code'] === '') $errors[] = 'Inquiry code is required.';
        if (!ctype_digit((string)$form['property_id'])) $errors[] = 'Pick a property.';
        if (!ctype_digit((string)$form['buyer_id']))    $errors[] = 'Pick a buyer.';
        if (!ctype_digit((string)$form['agent_id']))    $errors[] = 'Pick an agent.';
        if (!in_array($form['viewing_status'], $statuses, true)) $errors[] = 'Invalid status.';
        if ($form['viewing_date'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['viewing_date']))
            $errors[] = 'Viewing date must be YYYY-MM-DD.';

        if (!$errors) {
            // Unique inquiry_code
            $chk = $pdo->prepare('SELECT 1 FROM inquiries WHERE inquiry_code = :c LIMIT 1');
            $chk->execute([':c' => $form['inquiry_code']]);
            if ($chk->fetch()) $errors[] = 'Inquiry code already exists.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO inquiries
                       (inquiry_code, property_id, buyer_id, agent_id,
                        viewing_date, viewing_status, notes)
                     VALUES (:code, :p, :b, :a, :d, :s, :n)'
                );
                $stmt->execute([
                    ':code' => $form['inquiry_code'],
                    ':p'    => (int)$form['property_id'],
                    ':b'    => (int)$form['buyer_id'],
                    ':a'    => (int)$form['agent_id'],
                    ':d'    => $form['viewing_date'],
                    ':s'    => $form['viewing_status'],
                    ':n'    => $form['notes'] ?: null,
                ]);
                flash_set('success', 'Inquiry ' . $form['inquiry_code'] . ' created.');
                redirect('inquiries.php');
            } catch (PDOException $ex) {
                // BR5 trigger raises SQLSTATE '45000' -> friendly message.
                if ($ex->getCode() === '45000' || strpos($ex->getMessage(), 'BR5') !== false) {
                    $errors[] = 'BR5 violation: this property is Sold or Withdrawn and cannot accept new viewings.';
                } else {
                    $errors[] = 'Insert failed: ' . $ex->getMessage();
                }
            }
        }
    }
}

$page_title = 'New Viewing';
$active_nav = 'inquiries';
require_once __DIR__ . '/includes/header.php';
?>
<a href="inquiries.php" class="back-link">&larr; Back to inquiries</a>
<div class="card card-pad">
  <form method="post" class="form" data-validate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group">
        <label for="inquiry_code">Inquiry Code *</label>
        <input class="form-control" id="inquiry_code" name="inquiry_code" maxlength="20"
               value="<?= e($form['inquiry_code']) ?>" required>
        <span class="hint">e.g. INC-07 (unique)</span>
      </div>
      <div class="form-group">
        <label for="viewing_date">Viewing Date *</label>
        <input class="form-control" type="date" id="viewing_date" name="viewing_date"
               value="<?= e($form['viewing_date']) ?>" required>
      </div>
      <div class="form-group full">
        <label for="property_id">Property * <span class="muted">(only Active listings shown &mdash; BR5)</span></label>
        <select class="form-control" id="property_id" name="property_id" required>
          <option value="">— select property —</option>
          <?php foreach ($properties as $p): ?>
            <option value="<?= (int)$p['property_id'] ?>" <?= (string)$form['property_id']===(string)$p['property_id']?'selected':'' ?>>
              <?= e($p['property_code']) ?> &middot; <?= e($p['address']) ?> (<?= e($p['type']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (!$properties): ?>
          <span class="field-error">No active properties available. Add or reactivate a property first.</span>
        <?php endif; ?>
      </div>
      <div class="form-group">
        <label for="buyer_id">Buyer *</label>
        <select class="form-control" id="buyer_id" name="buyer_id" required>
          <option value="">— select buyer —</option>
          <?php foreach ($buyers as $b): ?>
            <option value="<?= (int)$b['buyer_id'] ?>" <?= (string)$form['buyer_id']===(string)$b['buyer_id']?'selected':'' ?>>
              <?= e($b['name']) ?> (<?= e($b['buyer_code']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="agent_id">Agent *</label>
        <select class="form-control" id="agent_id" name="agent_id" required>
          <option value="">— select agent —</option>
          <?php foreach ($agents as $a): ?>
            <option value="<?= (int)$a['agent_id'] ?>" <?= (string)$form['agent_id']===(string)$a['agent_id']?'selected':'' ?>>
              <?= e($a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="viewing_status">Status *</label>
        <select class="form-control" id="viewing_status" name="viewing_status">
          <?php foreach ($statuses as $s): ?>
            <option value="<?= e($s) ?>" <?= $form['viewing_status']===$s?'selected':'' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group full">
        <label for="notes">Notes</label>
        <textarea class="form-control" id="notes" name="notes" maxlength="255"><?= e($form['notes']) ?></textarea>
      </div>
    </div>
    <?php if ($errors): ?>
      <div class="flash flash-error" style="margin: 14px 0;"><?= e(implode(' ', $errors)) ?></div>
    <?php endif; ?>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Save viewing</button>
      <a href="inquiries.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
