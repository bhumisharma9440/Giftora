<?php
require_once __DIR__ . '/../includes/auth.php';
if (!isCustomerLoggedIn() && !isAdminLoggedIn()) {
    requireCustomerLogin();
}

$pdo = getDB();
$orderId = (int)($_GET['id'] ?? 0);

if (isAdminLoggedIn()) {
    $stmt = $pdo->prepare('SELECT o.*, u.full_name AS customer_name, u.email AS customer_email, p.payment_method, p.payment_status, p.transaction_ref FROM orders o INNER JOIN users u ON u.id = o.user_id LEFT JOIN payments p ON p.order_id = o.id WHERE o.id = ? LIMIT 1');
    $stmt->execute([$orderId]);
} else {
    $stmt = $pdo->prepare('SELECT o.*, u.full_name AS customer_name, u.email AS customer_email, p.payment_method, p.payment_status, p.transaction_ref FROM orders o INNER JOIN users u ON u.id = o.user_id LEFT JOIN payments p ON p.order_id = o.id WHERE o.id = ? AND o.user_id = ? LIMIT 1');
    $stmt->execute([$orderId, $_SESSION['user_id']]);
}
$order = $stmt->fetch();

if (!$order) {
    exit('Invoice not found.');
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Invoice <?= e($order['order_number']) ?> – Giftora</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: #FAF7F2; color: #2D2235; }
    .brand { font-family: 'Playfair Display', serif; }
    .invoice-box { max-width: 820px; margin: 30px auto; background: #FFF; border: 1px solid #E8DFEE; border-radius: 20px; padding: 42px; }
    @media print { .no-print { display: none !important; } body { background: #FFF; } .invoice-box { border: none; margin: 0; padding: 12px; } }
  </style>
</head>
<body>
  <div class="invoice-box">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
      <div>
        <h2 class="brand mb-0">Giftora</h2>
        <div class="small text-muted">Online Gift Shop Management System<br>care@giftora.com · +91 1800-123-GIFT</div>
      </div>
      <div class="text-end">
        <h4 class="mb-1">TAX INVOICE</h4>
        <div class="small text-muted">
          Invoice #: <strong><?= e($order['order_number']) ?></strong><br>
          Date: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?><br>
          Status: <strong><?= e($order['status']) ?></strong>
        </div>
      </div>
    </div>

    <div class="row mb-4 small">
      <div class="col-sm-6">
        <div class="text-uppercase text-muted fw-bold mb-1">Billed To</div>
        <strong><?= e($order['customer_name']) ?></strong><br>
        <?= e($order['customer_email']) ?>
      </div>
      <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
        <div class="text-uppercase text-muted fw-bold mb-1">Shipped To</div>
        <strong><?= e($order['shipping_name']) ?></strong><br>
        <?= e($order['shipping_address']) ?><br>
        <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> – <?= e($order['shipping_postal']) ?><br>
        Phone: <?= e($order['shipping_phone']) ?>
      </div>
    </div>

    <table class="table table-bordered align-middle small mb-4">
      <thead class="table-light">
        <tr>
          <th>#</th>
          <th>Gift Item</th>
          <th class="text-end">Unit Price</th>
          <th class="text-center">Qty</th>
          <th class="text-end">Line Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $i => $it): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($it['product_name']) ?></td>
            <td class="text-end"><?= formatPrice((float)$it['unit_price']) ?></td>
            <td class="text-center"><?= (int)$it['quantity'] ?></td>
            <td class="text-end fw-semibold"><?= formatPrice((float)$it['line_total']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="row justify-content-end">
      <div class="col-sm-5 small">
        <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span><?= formatPrice((float)$order['subtotal']) ?></span></div>
        <?php if ((float)$order['gift_wrap_total'] > 0): ?>
          <div class="d-flex justify-content-between mb-1"><span>Gift Wrapping</span><span><?= formatPrice((float)$order['gift_wrap_total']) ?></span></div>
        <?php endif; ?>
        <?php if ((float)$order['greeting_card_total'] > 0): ?>
          <div class="d-flex justify-content-between mb-1"><span>Greeting Cards</span><span><?= formatPrice((float)$order['greeting_card_total']) ?></span></div>
        <?php endif; ?>
        <?php if ((float)$order['discount_amount'] > 0): ?>
          <div class="d-flex justify-content-between mb-1 text-success"><span>Coupon Discount</span><span>-<?= formatPrice((float)$order['discount_amount']) ?></span></div>
        <?php endif; ?>
        <div class="d-flex justify-content-between mb-2"><span>Shipping</span><span><?= (float)$order['shipping_fee'] == 0 ? 'FREE' : formatPrice((float)$order['shipping_fee']) ?></span></div>
        <div class="d-flex justify-content-between border-top pt-2 fs-6 fw-bold"><span>Total Paid</span><span><?= formatPrice((float)$order['total_amount']) ?></span></div>
        <div class="text-muted mt-2">Payment: <?= e($order['payment_method']) ?> (<?= e($order['payment_status']) ?>) · Ref: <?= e($order['transaction_ref']) ?></div>
      </div>
    </div>

    <div class="text-center mt-5 no-print">
      <button onclick="window.print()" class="btn btn-dark rounded-pill px-4">Print / Save as PDF</button>
      <button onclick="window.close()" class="btn btn-outline-secondary rounded-pill px-4 ms-2">Close</button>
    </div>
  </div>
</body>
</html>
