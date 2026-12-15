<?php
$adminPage = 'coupons';
$adminTitle = 'Coupons & Discounts – Giftora Admin';
$adminHeading = 'Coupon Codes & Discounts';
require_once __DIR__ . '/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $desc = trim((string)($_POST['description'] ?? ''));
        $type = ($_POST['discount_type'] ?? 'percentage') === 'fixed' ? 'fixed' : 'percentage';
        $val  = (float)($_POST['discount_value'] ?? 0);
        $min  = (float)($_POST['min_order_amount'] ?? 0);
        $max  = $_POST['max_discount'] !== '' ? (float)$_POST['max_discount'] : null;
        $exp  = trim((string)($_POST['expires_at'] ?? '')) ?: null;

        if ($code !== '' && $val > 0) {
            try {
                $pdo->prepare('INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_discount, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$code, $desc, $type, $val, $min, $max, $exp]);
                setFlash('success', 'Coupon "' . $code . '" created.');
            } catch (PDOException $e) {
                setFlash('danger', 'Coupon code already exists.');
            }
        }
    } elseif ($action === 'toggle') {
        $cid = (int)($_POST['coupon_id'] ?? 0);
        $pdo->prepare('UPDATE coupons SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$cid]);
        setFlash('info', 'Coupon status toggled.');
    } elseif ($action === 'delete') {
        $cid = (int)($_POST['coupon_id'] ?? 0);
        $pdo->prepare('DELETE FROM coupons WHERE id = ?')->execute([$cid]);
        setFlash('success', 'Coupon deleted.');
    }
    redirect('admin/coupons.php');
}

$coupons = $pdo->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="admin-card overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table small">
          <thead>
            <tr>
              <th class="ps-4">Code</th>
              <th>Discount</th>
              <th>Min Order</th>
              <th>Used</th>
              <th>Expires</th>
              <th>Status</th>
              <th class="text-end pe-4">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($coupons as $c): ?>
              <tr>
                <td class="ps-4 fw-bold"><code><?= e($c['code']) ?></code></td>
                <td><?= $c['discount_type'] === 'percentage' ? (float)$c['discount_value'] . '%' : formatPrice((float)$c['discount_value']) ?></td>
                <td><?= formatPrice((float)$c['min_order_amount']) ?></td>
                <td><?= (int)$c['used_count'] ?></td>
                <td><?= e($c['expires_at'] ?: 'No Expiry') ?></td>
                <td>
                  <span class="badge rounded-pill <?= $c['is_active'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                    <?= $c['is_active'] ? 'Active' : 'Inactive' ?>
                  </span>
                </td>
                <td class="text-end pe-4">
                  <form method="post" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="coupon_id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2">Toggle</button>
                  </form>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete coupon?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="coupon_id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="admin-card p-4">
      <h6 class="fw-bold mb-3">Create New Coupon</h6>
      <form method="post" class="d-grid gap-3">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add">
        <div>
          <label class="form-label small fw-semibold">Coupon Code *</label>
          <input type="text" name="code" class="form-control form-control-sm text-uppercase" required placeholder="LOVE15">
        </div>
        <div>
          <label class="form-label small fw-semibold">Description</label>
          <input type="text" name="description" class="form-control form-control-sm" placeholder="15% off anniversary gifts">
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label small fw-semibold">Type</label>
            <select name="discount_type" class="form-select form-select-sm">
              <option value="percentage">Percentage (%)</option>
              <option value="fixed">Fixed (₹)</option>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Value *</label>
            <input type="number" step="0.01" name="discount_value" class="form-control form-control-sm" required>
          </div>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label small fw-semibold">Min Order (₹)</label>
            <input type="number" step="0.01" name="min_order_amount" class="form-control form-control-sm" value="0">
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Max Discount (₹)</label>
            <input type="number" step="0.01" name="max_discount" class="form-control form-control-sm" placeholder="Optional">
          </div>
        </div>
        <div>
          <label class="form-label small fw-semibold">Expiry Date</label>
          <input type="date" name="expires_at" class="form-control form-control-sm">
        </div>
        <button type="submit" class="btn btn-dark btn-sm rounded-pill">Create Coupon</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
