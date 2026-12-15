<?php
require_once __DIR__ . '/../includes/auth.php';
requireCustomerLogin();

$pdo = getDB();
$stmt = $pdo->prepare('
  SELECT o.*, p.payment_method, p.payment_status,
         (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS item_count
  FROM orders o
  LEFT JOIN payments p ON p.order_id = o.id
  WHERE o.user_id = ?
  ORDER BY o.created_at DESC
');
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders – Giftora';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <div class="section-eyebrow">Order Tracking</div>
      <h1 class="section-title mb-0">My Gift Orders</h1>
    </div>
    <a href="<?= e(url('shop.php')) ?>" class="btn btn-plum btn-sm rounded-pill px-3">Shop More Gifts</a>
  </div>

  <?php if (empty($orders)): ?>
    <div class="soft-panel p-5 text-center">
      <div class="fs-1 text-lavender-dark mb-3"><i class="fa-solid fa-box-open"></i></div>
      <h4 class="font-serif text-plum">No orders placed yet</h4>
      <p class="small text-muted mb-4">Once you send your first gift, you can track its status and download invoices right here.</p>
      <a href="<?= e(url('shop.php')) ?>" class="btn btn-plum rounded-pill px-4">Explore Gifts</a>
    </div>
  <?php else: ?>
    <div class="soft-panel overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr class="small text-uppercase text-muted">
              <th class="ps-4 py-3">Order #</th>
              <th>Date</th>
              <th>Recipient</th>
              <th>Items</th>
              <th>Payment</th>
              <th>Total</th>
              <th>Status</th>
              <th class="text-end pe-4">Actions</th>
            </tr>
          </thead>
          <tbody class="small">
            <?php foreach ($orders as $ord): ?>
              <tr>
                <td class="ps-4 fw-bold text-plum"><?= e($ord['order_number']) ?></td>
                <td><?= date('d M Y', strtotime($ord['created_at'])) ?></td>
                <td><?= e($ord['shipping_name']) ?></td>
                <td><?= (int)$ord['item_count'] ?></td>
                <td><?= e($ord['payment_method']) ?> <span class="text-muted">(<?= e($ord['payment_status']) ?>)</span></td>
                <td class="fw-bold"><?= formatPrice((float)$ord['total_amount']) ?></td>
                <td><span class="badge rounded-pill <?= statusBadgeClass($ord['status']) ?>"><?= e($ord['status']) ?></span></td>
                <td class="text-end pe-4">
                  <a href="<?= e(url('customer/order-details.php?id=' . (int)$ord['id'])) ?>" class="btn btn-outline-plum btn-sm rounded-pill px-3">Details</a>
                  <a href="<?= e(url('customer/invoice.php?id=' . (int)$ord['id'])) ?>" class="btn btn-link btn-sm text-lavender-dark text-decoration-none" target="_blank" title="Invoice">
                    <i class="fa-solid fa-print"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
