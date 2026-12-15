<?php
require_once __DIR__ . '/../includes/auth.php';
requireCustomerLogin();

$pdo = getDB();
$user = currentCustomer($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid security token.');
        redirect('customer/addresses.php');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $label  = trim((string)($_POST['label'] ?? 'Home'));
        $name   = trim((string)($_POST['recipient_name'] ?? ''));
        $phone  = trim((string)($_POST['phone'] ?? ''));
        $line1  = trim((string)($_POST['address_line1'] ?? ''));
        $line2  = trim((string)($_POST['address_line2'] ?? ''));
        $city   = trim((string)($_POST['city'] ?? ''));
        $state  = trim((string)($_POST['state'] ?? ''));
        $postal = trim((string)($_POST['postal_code'] ?? ''));
        $isDef  = !empty($_POST['is_default']) ? 1 : 0;

        if ($name === '' || $phone === '' || $line1 === '' || $city === '' || $state === '' || $postal === '') {
            setFlash('danger', 'Please fill in all required address fields.');
        } else {
            if ($isDef) {
                $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')->execute([$user['id']]);
            }
            $ins = $pdo->prepare(
                'INSERT INTO addresses (user_id, label, recipient_name, phone, address_line1, address_line2, city, state, postal_code, is_default)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$user['id'], $label ?: 'Home', $name, $phone, $line1, $line2 ?: null, $city, $state, $postal, $isDef]);
            setFlash('success', 'Address added to your address book.');
        }
        redirect('customer/addresses.php');
    }

    if ($action === 'set_default') {
        $addrId = (int)($_POST['address_id'] ?? 0);
        $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')->execute([$user['id']]);
        $pdo->prepare('UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?')->execute([$addrId, $user['id']]);
        setFlash('success', 'Default address updated.');
        redirect('customer/addresses.php');
    }

    if ($action === 'delete') {
        $addrId = (int)($_POST['address_id'] ?? 0);
        $pdo->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?')->execute([$addrId, $user['id']]);
        setFlash('info', 'Address removed.');
        redirect('customer/addresses.php');
    }
}

$stmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
$stmt->execute([$user['id']]);
$addresses = $stmt->fetchAll();

$pageTitle = 'Saved Addresses – Giftora';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <div class="section-eyebrow">Account</div>
      <h1 class="section-title mb-0">Saved Delivery Addresses</h1>
    </div>
    <a href="<?= e(url('customer/profile.php')) ?>" class="btn btn-outline-plum btn-sm rounded-pill px-3">Back to Profile</a>
  </div>

  <div class="row g-4">
    <div class="col-lg-7">
      <?php if (empty($addresses)): ?>
        <div class="soft-panel p-4 text-center text-muted small">No saved addresses yet. Add one on the right.</div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($addresses as $addr): ?>
            <div class="col-md-6">
              <div class="soft-panel p-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge bg-lavender-tint text-plum rounded-pill"><?= e($addr['label']) ?></span>
                  <?php if ((int)$addr['is_default'] === 1): ?>
                    <span class="badge bg-success-subtle text-success-emphasis rounded-pill">Default</span>
                  <?php endif; ?>
                </div>
                <strong class="text-plum"><?= e($addr['recipient_name']) ?></strong>
                <p class="small text-muted flex-grow-1 mb-3 mt-1">
                  <?= e($addr['address_line1']) ?><?= $addr['address_line2'] ? ', ' . e($addr['address_line2']) : '' ?><br>
                  <?= e($addr['city']) ?>, <?= e($addr['state']) ?> – <?= e($addr['postal_code']) ?><br>
                  Phone: <?= e($addr['phone']) ?>
                </p>
                <div class="d-flex gap-2">
                  <?php if ((int)$addr['is_default'] === 0): ?>
                    <form method="post">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="set_default">
                      <input type="hidden" name="address_id" value="<?= (int)$addr['id'] ?>">
                      <button type="submit" class="btn btn-outline-plum btn-sm rounded-pill">Set Default</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" onsubmit="return confirm('Delete this address?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="address_id" value="<?= (int)$addr['id'] ?>">
                    <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none">Delete</button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-5">
      <div class="soft-panel p-4">
        <h5 class="font-serif text-plum mb-3">Add New Address</h5>
        <form method="post" class="row g-3">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="add">
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Label</label>
            <input type="text" name="label" class="form-control form-control-sm rounded-3" value="Home" placeholder="Home / Office">
          </div>
          <div class="col-md-7">
            <label class="form-label small fw-semibold">Recipient Name</label>
            <input type="text" name="recipient_name" class="form-control form-control-sm rounded-3" required value="<?= e($user['full_name']) ?>">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Phone</label>
            <input type="text" name="phone" class="form-control form-control-sm rounded-3" required value="<?= e($user['phone'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Address Line 1</label>
            <input type="text" name="address_line1" class="form-control form-control-sm rounded-3" required placeholder="Flat, Building, Street">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Address Line 2 (Optional)</label>
            <input type="text" name="address_line2" class="form-control form-control-sm rounded-3" placeholder="Landmark / Area">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">City</label>
            <input type="text" name="city" class="form-control form-control-sm rounded-3" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">State</label>
            <input type="text" name="state" class="form-control form-control-sm rounded-3" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">PIN Code</label>
            <input type="text" name="postal_code" class="form-control form-control-sm rounded-3" required>
          </div>
          <div class="col-12">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="is_default" value="1" id="addrDefault">
              <label class="form-check-label small" for="addrDefault">Make this my default shipping address</label>
            </div>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-plum btn-sm rounded-pill px-4">Save Address</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
