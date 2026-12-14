<?php
/**
 * property_edit.php
 * ---------------------------------------------------------------------------
 * Edit an existing property. Loads by id, updates via prepared statement.
 * ---------------------------------------------------------------------------
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
auth_require_login();

$id = $_GET['id'] ?? '';
if (!ctype_digit((string)$id)) {
    flash_set('error', 'Invalid property id.');
    redirect('properties.php');
}
$id = (int)$id;

$stmt = $pdo->prepare(
    'SELECT * FROM properties WHERE property_id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$property = $stmt->fetch();

if (!$property) {
    flash_set('error', 'Property not found.');
    redirect('properties.php');
}

$owners = $pdo->query('SELECT owner_id, name FROM owners ORDER BY name')->fetchAll();
$agents = $pdo->query('SELECT agent_id, name FROM agents ORDER BY name')->fetchAll();
$types     = ['House','Condo','Lot','Commercial','Apartment'];
$statuses  = ['Active','Sold','Withdrawn'];

$errors = [];
$form = [
    'property_code' => $property['property_code'],
    'address'       => $property['address'],
    'type'          => $property['type'],
    'asking_price'  => $property['asking_price'],
    'status'        => $property['status'],
    'owner_id'      => $property['owner_id'],
    'agent_id'      => $property['agent_id'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $form['property_code'] = trim($_POST['property_code'] ?? '');
        $form['address']       = trim($_POST['address']       ?? '');
        $form['type']          = trim($_POST['type']          ?? '');
        $form['asking_price']  = trim($_POST['asking_price']  ?? '');
        $form['status']        = trim($_POST['status']        ?? '');
        $form['owner_id']      = $_POST['owner_id']           ?? '';
        $form['agent_id']      = $_POST['agent_id']           ?? '';

        if ($form['property_code'] === '') $errors[] = 'Property code is required.';
        if ($form['address'] === '')       $errors[] = 'Address is required.';
        if (!in_array($form['type'], $types, true))     $errors[] = 'Invalid property type.';
        if (!in_array($form['status'], $statuses, true))$errors[] = 'Invalid status.';
        if ($form['asking_price'] === '' || !is_numeric($form['asking_price']) || (float)$form['asking_price'] <= 0)
            $errors[] = 'Asking price must be a positive number.';
        if (!ctype_digit((string)$form['owner_id'])) $errors[] = 'Pick an owner.';
        if (!ctype_digit((string)$form['agent_id'])) $errors[] = 'Pick an agent.';

        // Unique code check (excluding current row)
        if (!$errors) {
            $chk = $pdo->prepare('SELECT 1 FROM properties WHERE property_code = :c AND property_id <> :id LIMIT 1');
            $chk->execute([':c' => $form['property_code'], ':id' => $id]);
            if ($chk->fetch()) $errors[] = 'Property code already used by another property.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare(
                'UPDATE properties
                    SET property_code = :code,
                        address       = :addr,
                        type          = :type,
                        asking_price  = :price,
                        status        = :status,
                        owner_id      = :owner,
                        agent_id      = :agent
                  WHERE property_id   = :id'
            );
            $ok = $stmt->execute([
                ':code'   => $form['property_code'],
                ':addr'   => $form['address'],
                ':type'   => $form['type'],
                ':price'  => (float)$form['asking_price'],
                ':status' => $form['status'],
                ':owner'  => (int)$form['owner_id'],
                ':agent'  => (int)$form['agent_id'],
                ':id'     => $id,
            ]);
            if ($ok) {
                flash_set('success', 'Property ' . $form['property_code'] . ' updated.');
                redirect('properties.php');
            }
            $errors[] = 'Update failed.';
        }
    }
}

$page_title = 'Edit Property';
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
      </div>
    </div>

    <?php if ($errors): ?>
      <div class="flash flash-error" style="margin: 14px 0;"><?= e(implode(' ', $errors)) ?></div>
    <?php endif; ?>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Save changes</button>
      <a href="properties.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
