<?php
$adminPage = 'customers';
$adminTitle = 'Customers – Giftora Admin';
$adminHeading = 'Registered Customers';
require_once __DIR__ . '/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $uid = (int)($_POST['user_id'] ?? 0);
    $newState = (int)($_POST['is_active'] ?? 1);
    if ($uid > 0) {
        $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$newState, $uid]);
        setFlash('success', 'Customer account status updated.');
    }
    redirect('admin/customers.php');
}

$customers = $pdo->query("
  SELECT u.*,
         (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS order_count,
         (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE user_id = u.id AND status != 'Cancelled') AS total_spent
  FROM users u
  ORDER BY u.created_at DESC
")->fetchAll();
?>

<div class="admin-card overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 admin-table small">
      <thead>
        <tr>
          <th class="ps-4">Customer</th>
          <th>Phone</th>
          <th>Joined</th>
          <th>Orders</th>
          <th>Lifetime Spend</th>
          <th>Status</th>
          <th class="text-end pe-4">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td class="ps-4">
              <div class="fw-bold"><?= e($c['full_name']) ?></div>
              <div class="text-muted"><?= e($c['email']) ?></div>
            </td>
            <td><?= e($c['phone'] ?: '—') ?></td>
            <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
            <td><span class="badge bg-light text-dark border"><?= (int)$c['order_count'] ?></span></td>
            <td class="fw-bold"><?= formatPrice((float)$c['total_spent']) ?></td>
            <td>
              <span class="badge rounded-pill <?= $c['is_active'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                <?= $c['is_active'] ? 'Active' : 'Suspended' ?>
              </span>
            </td>
            <td class="text-end pe-4">
              <form method="post" class="d-inline">
                <?= csrfField() ?>
                <input type="hidden" name="user_id" value="<?= (int)$c['id'] ?>">
                <input type="hidden" name="is_active" value="<?= $c['is_active'] ? 0 : 1 ?>">
                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-3">
                  <?= $c['is_active'] ? 'Suspend' : 'Activate' ?>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
