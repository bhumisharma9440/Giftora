<?php
$adminPage = 'orders';
$adminTitle = 'Orders Management – Giftora Admin';
$adminHeading = 'All Customer Orders';
require_once __DIR__ . '/includes/admin_header.php';

$statusFilter = trim((string)($_GET['status'] ?? ''));
$where = '1=1';
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'], true)) {
    $where = 'o.status = ?';
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare("
  SELECT o.*, u.full_name AS customer_name, p.payment_method, p.payment_status
  FROM orders o
  INNER JOIN users u ON u.id = o.user_id
  LEFT JOIN payments p ON p.order_id = o.id
  WHERE $where
  ORDER BY o.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>

<div class="d-flex flex-wrap gap-2 mb-4">
  <?php foreach (['' => 'All Orders', 'Pending' => 'Pending', 'Confirmed' => 'Confirmed', 'Shipped' => 'Shipped', 'Delivered' => 'Delivered', 'Cancelled' => 'Cancelled'] as $val => $lbl): ?>
    <a href="<?= e(url('admin/orders.php' . ($val ? '?status=' . $val : ''))) ?>"
       class="btn btn-sm rounded-pill <?= $statusFilter === $val ? 'btn-dark' : 'btn-outline-secondary' ?>">
      <?= e($lbl) ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="admin-card overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 admin-table small">
      <thead>
        <tr>
          <th class="ps-4">Order #</th>
          <th>Date</th>
          <th>Customer</th>
          <th>Delivery Date</th>
          <th>Payment</th>
          <th>Total</th>
          <th>Status</th>
          <th class="text-end pe-4">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $ord): ?>
          <tr>
            <td class="ps-4 fw-bold"><?= e($ord['order_number']) ?></td>
            <td><?= date('d M Y', strtotime($ord['created_at'])) ?></td>
            <td><?= e($ord['customer_name']) ?></td>
            <td><?= e($ord['delivery_date'] ?: '—') ?></td>
            <td><?= e($ord['payment_method']) ?> <span class="text-muted">(<?= e($ord['payment_status']) ?>)</span></td>
            <td class="fw-bold"><?= formatPrice((float)$ord['total_amount']) ?></td>
            <td><span class="badge rounded-pill <?= statusBadgeClass($ord['status']) ?>"><?= e($ord['status']) ?></span></td>
            <td class="text-end pe-4">
              <a href="<?= e(url('admin/order-view.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">Manage</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
