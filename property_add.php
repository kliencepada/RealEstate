<?php
/**
 * property_add.php
 * ---------------------------------------------------------------------------
 * Create a new property. Pulls owners + agents for the dropdowns.
 * Enforces uniqueness of property_code on the application side too.
 * ---------------------------------------------------------------------------
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

// Dropdown data (prepared statements not strictly needed; they take no params)
$owners = $pdo->query('SELECT owner_id, name FROM owners ORDER BY name')->fetchAll();
$agents = $pdo->query('SELECT agent_id, name FROM agents ORDER BY name')->fetchAll();

$types = ['House','Condo','Lot','Commercial','Apartment'];
$statuses = ['Active','Sold','Withdrawn'];

$errors = [];
$form = [
    'property_code' => '',
    'address'       => '',
    'type'          => 'House',
    'asking_price'  => '',
    'status'        => 'Active',
    'owner_id'      => '',
    'agent_id'      => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $form['property_code'] = trim($_POST['property_code'] ?? '');
        $form['address']       = trim($_POST['address']       ?? '');
        $form['type']          = trim($_POST['type']          ?? 'House');
        $form['asking_price']  = trim($_POST['asking_price']  ?? '');
        $form['status']        = trim($_POST['status']        ?? 'Active');
        $form['owner_id']      = $_POST['owner_id']           ?? '';
        $form['agent_id']      = $_POST['agent_id']           ?? '';

        if ($form['property_code'] === '') $errors[] = 'Property code is required.';
        if ($form['address'] === '')       $errors[] = 'Address is required.';
        if (!in_array($form['type'], $types, true))     $errors[] = 'Invalid property type.';
        if (!in_array($form['status'], $statuses, true))$errors[] = 'Invalid status.';
        if ($form['asking_price'] === '' || !is_numeric($form['asking_price']) || (float)$form['asking_price'] <= 0)
            $errors[] = 'Asking price must be a positive number.';
        if ($form['owner_id'] === '' || !ctype_digit((string)$form['owner_id'])) $errors[] = 'Pick an owner.';
        if ($form['agent_id'] === '' || !ctype_digit((string)$form['agent_id'])) $errors[] = 'Pick an agent.';

        // Unique code check
        if (!$errors) {
            $chk = $pdo->prepare('SELECT 1 FROM properties WHERE property_code = :c LIMIT 1');
            $chk->execute([':c' => $form['property_code']]);
            if ($chk->fetch()) $errors[] = 'Property code already exists.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare(
                'INSERT INTO properties
                   (property_code, address, type, asking_price, status, owner_id, agent_id)
                 VALUES (:code, :addr, :type, :price, :status, :owner, :agent)'
            );
            $ok = $stmt->execute([
                ':code'   => $form['property_code'],
                ':addr'   => $form['address'],
                ':type'   => $form['type'],
                ':price'  => (float)$form['asking_price'],
                ':status' => $form['status'],
                ':owner'  => (int)$form['owner_id'],
                ':agent'  => (int)$form['agent_id'],
            ]);
            if ($ok) {
                flash_set('success', 'Property ' . $form['property_code'] . ' created.');
                redirect('properties.php');
            }
            $errors[] = 'Insert failed.';
        }
    }
}

$page_title = 'New Property';
$active_nav = 'properties';
require_once __DIR__ . '/includes/header.php';
?>
<a href="properties.php" class="back-link">&larr; Back to properties</a>

<div class="card card-pad">
  <form method="post" class="form" data-validate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group">
        <label for="property_code">Property Code *</label>
        <input class="form-control" id="property_code" name="property_code"
               value="<?= e($form['property_code']) ?>" required maxlength="20">
        <span class="hint">e.g. PR-06 (must be unique)</span>
      </div>
      <div class="form-group">
        <label for="type">Type *</label>
        <select class="form-control" id="type" name="type">
          <?php foreach ($types as $t): ?>
            <option value="<?= e($t) ?>" <?= $form['type']===$t?'selected':'' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group full">
        <label for="address">Address *</label>
        <input class="form-control" id="address" name="address"
               value="<?= e($form['address']) ?>" required maxlength="200">
      </div>
      <div class="form-group">
        <label for="asking_price">Asking Price (PHP) *</label>
        <input class="form-control" id="asking_price" name="asking_price" type="number"
               step="0.01" min="0" value="<?= e($form['asking_price']) ?>" required>
      </div>
      <div class="form-group">
        <label for="status">Status *</label>
        <select class="form-control" id="status" name="status">
          <?php foreach ($statuses as $s): ?>
            <option value="<?= e($s) ?>" <?= $form['status']===$s?'selected':'' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
        <span class="hint">Sold or Withdrawn blocks new viewings (BR5).</span>
      </div>
      <div class="form-group">
        <label for="owner_id">Owner *</label>
        <select class="form-control" id="owner_id" name="owner_id" required>
          <option value="">— select owner —</option>
          <?php foreach ($owners as $o): ?>
            <option value="<?= (int)$o['owner_id'] ?>" <?= (string)$form['owner_id']===(string)$o['owner_id']?'selected':'' ?>>
              <?= e($o['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <span class="hint"><a href="owners.php">Manage owners</a></span>
      </div>
      <div class="form-group">
        <label for="agent_id">Assigned Agent *</label>
        <select class="form-control" id="agent_id" name="agent_id" required>
          <option value="">— select agent —</option>
          <?php foreach ($agents as $a): ?>
            <option value="<?= (int)$a['agent_id'] ?>" <?= (string)$form['agent_id']===(string)$a['agent_id']?'selected':'' ?>>
              <?= e($a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <span class="hint"><a href="agents.php">Manage agents</a></span>
      </div>
    </div>

    <?php if ($errors): ?>
      <div class="flash flash-error" style="margin: 14px 0;"><?= e(implode(' ', $errors)) ?></div>
    <?php endif; ?>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Save property</button>
      <a href="properties.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
