<?php
require_once __DIR__ . '/includes/auth.php';
requireCustomerLogin();

$pdo = getDB();
$orderNumber = trim((string)($_GET['order'] ?? ''));

$stmt = $pdo->prepare('
  SELECT o.*, p.payment_method, p.payment_status, p.transaction_ref
  FROM orders o
  LEFT JOIN payments p ON p.order_id = o.id
  WHERE o.order_number = ? AND o.user_id = ?
  LIMIT 1
');
$stmt->execute([$orderNumber, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('customer/orders.php');
}

$pageTitle = 'Order Confirmed – Giftora';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-5">
  <div class="soft-panel p-5 text-center mx-auto" style="max-width: 680px;">
    <div class="mx-auto mb-3 d-grid place-items-center rounded-circle bg-success-subtle text-success" style="width: 76px; height: 76px; font-size: 2rem;">
      <i class="fa-solid fa-check"></i>
    </div>
    <div class="section-eyebrow">Thank You For Gifting With Giftora</div>
    <h1 class="font-serif text-plum mt-1 mb-2">Your Gift Order is Confirmed!</h1>
    <p class="text-muted small mb-4">
      Order <strong><?= e($order['order_number']) ?></strong> has been received and our gifting curators are preparing your package with care.
    </p>

    <div class="p-4 rounded-4 bg-cream border border-lavender text-start small mb-4">
      <div class="row g-2">
        <div class="col-6"><span class="text-muted">Order Number:</span><br><strong class="text-plum"><?= e($order['order_number']) ?></strong></div>
        <div class="col-6"><span class="text-muted">Status:</span><br><span class="badge rounded-pill <?= statusBadgeClass($order['status']) ?>"><?= e($order['status']) ?></span></div>
        <div class="col-6"><span class="text-muted">Deliver To:</span><br><strong><?= e($order['shipping_name']) ?></strong>, <?= e($order['shipping_city']) ?></div>
        <div class="col-6"><span class="text-muted">Scheduled Date:</span><br><strong><?= e($order['delivery_date'] ?: 'Standard 3–4 Days') ?></strong></div>
        <div class="col-6"><span class="text-muted">Payment:</span><br><strong><?= e($order['payment_method']) ?></strong> (<?= e($order['payment_status']) ?>)</div>
        <div class="col-6"><span class="text-muted">Total Amount:</span><br><strong class="text-plum fs-6"><?= formatPrice((float)$order['total_amount']) ?></strong></div>
      </div>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
      <a href="<?= e(url('customer/order-details.php?id=' . (int)$order['id'])) ?>" class="btn btn-plum rounded-pill px-4">
        <i class="fa-solid fa-box-open me-1"></i>Track Order
      </a>
      <a href="<?= e(url('customer/invoice.php?id=' . (int)$order['id'])) ?>" class="btn btn-outline-plum rounded-pill px-4" target="_blank">
        <i class="fa-solid fa-print me-1"></i>Print Invoice
      </a>
      <a href="<?= e(url('shop.php')) ?>" class="btn btn-link text-lavender-dark text-decoration-none fw-semibold">
        Continue Shopping
      </a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
