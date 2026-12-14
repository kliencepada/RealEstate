<?php
/**
 * inquiry_edit.php
 * ---------------------------------------------------------------------------
 * Edit an existing viewing/inquiry. Looked up by inquiry_code (URL param).
 *
 * Notes:
 *   - The viewing_status field lets the user mark a viewing as Completed,
 *     Cancelled, or Rescheduled after the fact.
 *   - We allow changing the property even to a non-active one only if the
 *     inquiry already exists (BR5 only applies to NEW viewings, per the
 *     trigger BEFORE INSERT -- updates are not blocked). The UI still
 *     shows all properties so the user can see what is being edited.
 * ---------------------------------------------------------------------------
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$code = $_GET['id'] ?? '';
if ($code === '') {
    flash_set('error', 'Inquiry code is missing.');
    redirect('inquiries.php');
}

$stmt = $pdo->prepare('SELECT * FROM inquiries WHERE inquiry_code = :c LIMIT 1');
$stmt->execute([':c' => $code]);
$inquiry = $stmt->fetch();
if (!$inquiry) {
    flash_set('error', 'Inquiry not found.');
    redirect('inquiries.php');
}

$properties = $pdo->query('SELECT property_id, property_code, address, type, status FROM properties ORDER BY property_code')->fetchAll();
$buyers = $pdo->query('SELECT buyer_id, buyer_code, name FROM buyers ORDER BY name')->fetchAll();
$agents = $pdo->query('SELECT agent_id, name FROM agents ORDER BY name')->fetchAll();
$statuses = ['Scheduled','Completed','Cancelled','Rescheduled'];

$errors = [];
$form = [
    'inquiry_code'   => $inquiry['inquiry_code'],
    'property_id'    => $inquiry['property_id'],
    'buyer_id'       => $inquiry['buyer_id'],
    'agent_id'       => $inquiry['agent_id'],
    'viewing_date'   => $inquiry['viewing_date'],
    'viewing_status' => $inquiry['viewing_status'],
    'notes'          => $inquiry['notes'] ?? '',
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
        $form['viewing_status'] = trim($_POST['viewing_status'] ?? '');
        $form['notes']          = trim($_POST['notes']          ?? '');

        if ($form['inquiry_code'] === '') $errors[] = 'Inquiry code is required.';
        if (!ctype_digit((string)$form['property_id'])) $errors[] = 'Pick a property.';
        if (!ctype_digit((string)$form['buyer_id']))    $errors[] = 'Pick a buyer.';
        if (!ctype_digit((string)$form['agent_id']))    $errors[] = 'Pick an agent.';
        if (!in_array($form['viewing_status'], $statuses, true)) $errors[] = 'Invalid status.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['viewing_date']))
            $errors[] = 'Viewing date must be YYYY-MM-DD.';

        if (!$errors) {
            $chk = $pdo->prepare('SELECT 1 FROM inquiries WHERE inquiry_code = :c AND inquiry_id <> :id LIMIT 1');
            $chk->execute([':c' => $form['inquiry_code'], ':id' => (int)$inquiry['inquiry_id']]);
            if ($chk->fetch()) $errors[] = 'Inquiry code already used.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare(
                'UPDATE inquiries
                    SET inquiry_code   = :code,
                        property_id    = :p,
                        buyer_id       = :b,
                        agent_id       = :a,
                        viewing_date   = :d,
                        viewing_status = :s,
                        notes          = :n
                  WHERE inquiry_id     = :id'
            );
            if ($stmt->execute([
                ':code' => $form['inquiry_code'],
                ':p'    => (int)$form['property_id'],
                ':b'    => (int)$form['buyer_id'],
                ':a'    => (int)$form['agent_id'],
                ':d'    => $form['viewing_date'],
                ':s'    => $form['viewing_status'],
                ':n'    => $form['notes'] ?: null,
                ':id'   => (int)$inquiry['inquiry_id'],
            ])) {
                flash_set('success', 'Inquiry ' . $form['inquiry_code'] . ' updated.');
                redirect('inquiries.php');
            }
            $errors[] = 'Update failed.';
        }
    }
}

$page_title = 'Edit Viewing';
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
      </div>
      <div class="form-group">
        <label for="viewing_date">Viewing Date *</label>
        <input class="form-control" type="date" id="viewing_date" name="viewing_date"
               value="<?= e($form['viewing_date']) ?>" required>
      </div>
      <div class="form-group full">
        <label for="property_id">Property *</label>
        <select class="form-control" id="property_id" name="property_id" required>
          <option value="">— select property —</option>
          <?php foreach ($properties as $p): ?>
            <option value="<?= (int)$p['property_id'] ?>" <?= (string)$form['property_id']===(string)$p['property_id']?'selected':'' ?>>
              <?= e($p['property_code']) ?> &middot; <?= e($p['address']) ?> (<?= e($p['type']) ?>) [<?= e($p['status']) ?>]
            </option>
          <?php endforeach; ?>
        </select>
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
      <button type="submit" class="btn btn-primary">Save changes</button>
      <a href="inquiries.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
