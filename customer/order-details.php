<?php
require_once __DIR__ . '/../includes/auth.php';
requireCustomerLogin();

$pdo = getDB();
$orderId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
  SELECT o.*, p.payment_method, p.payment_status, p.transaction_ref
  FROM orders o
  LEFT JOIN payments p ON p.order_id = o.id
  WHERE o.id = ? AND o.user_id = ?
  LIMIT 1
');
$stmt->execute([$orderId, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('warning', 'Order not found.');
    redirect('customer/orders.php');
}

// Cancel eligible order (Pending or Confirmed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid security token.');
        redirect('customer/order-details.php?id=' . $orderId);
    }
    if (in_array($order['status'], ['Pending', 'Confirmed'], true)) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?")->execute([$orderId]);
            $pdo->prepare("UPDATE payments SET payment_status = IF(payment_status = 'Paid', 'Refunded', 'Failed') WHERE order_id = ?")->execute([$orderId]);

            // Restore inventory
            $itStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
            $itStmt->execute([$orderId]);
            $restore = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?');
            foreach ($itStmt->fetchAll() as $it) {
                $restore->execute([$it['quantity'], $it['product_id']]);
            }
            $pdo->commit();
            setFlash('info', 'Order ' . $order['order_number'] . ' has been cancelled.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('danger', 'Could not cancel order.');
        }
    } else {
        setFlash('warning', 'This order can no longer be cancelled.');
    }
    redirect('customer/order-details.php?id=' . $orderId);
}

$itemsStmt = $pdo->prepare('
  SELECT oi.*, gc.recipient_name, gc.gift_message, gc.gift_wrap_style, gc.gift_wrap_fee, gc.greeting_card_type, gc.greeting_card_fee, gc.delivery_date AS item_delivery_date
  FROM order_items oi
  LEFT JOIN gift_customization gc ON gc.order_item_id = oi.id
  WHERE oi.order_id = ?
');
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$steps = ['Pending', 'Confirmed', 'Shipped', 'Delivered'];
$currentIdx = array_search($order['status'], $steps, true);

$pageTitle = 'Order ' . $order['order_number'] . ' – Giftora';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <a href="<?= e(url('customer/orders.php')) ?>" class="small text-lavender-dark text-decoration-none fw-semibold">
        <i class="fa-solid fa-arrow-left me-1"></i>Back to Orders
      </a>
      <h1 class="section-title mb-0 mt-1">Order <?= e($order['order_number']) ?></h1>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= e(url('customer/invoice.php?id=' . (int)$order['id'])) ?>" class="btn btn-outline-plum btn-sm rounded-pill px-3" target="_blank">
        <i class="fa-solid fa-print me-1"></i>Print / Download Invoice
      </a>
      <?php if (in_array($order['status'], ['Pending', 'Confirmed'], true)): ?>
        <form method="post" onsubmit="return confirm('Are you sure you want to cancel this gift order?');">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="cancel_order">
          <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Cancel Order</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <!-- Order Status Tracker -->
  <div class="soft-panel p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h6 class="fw-bold text-plum mb-0">Live Delivery Status</h6>
      <span class="badge rounded-pill <?= statusBadgeClass($order['status']) ?>"><?= e($order['status']) ?></span>
    </div>

    <?php if ($order['status'] === 'Cancelled'): ?>
      <div class="alert alert-danger small rounded-3 mb-0 mt-3">This order was cancelled. Any paid amount has been marked for refund.</div>
    <?php else: ?>
      <div class="tracker-steps">
        <?php foreach ($steps as $idx => $label): ?>
          <div class="tracker-step <?= ($currentIdx !== false && $idx <= $currentIdx) ? 'done' : '' ?>">
            <div class="tracker-dot">
              <i class="fa-solid <?= $idx <= $currentIdx ? 'fa-check' : 'fa-circle' ?>" style="font-size:0.75rem;"></i>
            </div>
            <div class="small fw-semibold"><?= e($label) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="soft-panel p-4">
        <h5 class="font-serif text-plum mb-3">Gift Items &amp; Personalization</h5>
        <?php foreach ($items as $idx => $it): ?>
          <div class="<?= $idx > 0 ? 'pt-3 mt-3 border-top border-lavender' : '' ?>">
            <div class="d-flex justify-content-between">
              <div>
                <div class="fw-bold text-plum"><?= e($it['product_name']) ?></div>
                <div class="small text-muted">Qty: <?= (int)$it['quantity'] ?> &times; <?= formatPrice((float)$it['unit_price']) ?></div>
              </div>
              <div class="fw-bold"><?= formatPrice((float)$it['line_total']) ?></div>
            </div>
            <?php if (!empty($it['gift_wrap_style']) || !empty($it['gift_message']) || !empty($it['recipient_name'])): ?>
              <div class="mt-2 p-3 rounded-3 bg-cream small">
                <div class="d-flex flex-wrap gap-3">
                  <span><strong>Recipient:</strong> <?= e($it['recipient_name'] ?: $order['shipping_name']) ?></span>
                  <span><strong>Wrap:</strong> <?= e($it['gift_wrap_style'] ?: 'None') ?></span>
                  <span><strong>Card:</strong> <?= e($it['greeting_card_type'] ?: 'None') ?></span>
                </div>
                <?php if (!empty($it['gift_message'])): ?>
                  <div class="fst-italic text-muted mt-1">“<?= e($it['gift_message']) ?>”</div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="soft-panel p-4 mb-4">
        <h6 class="font-serif text-plum mb-3">Delivery &amp; Payment</h6>
        <div class="small text-muted mb-3">
          <strong class="text-plum d-block"><?= e($order['shipping_name']) ?></strong>
          <?= e($order['shipping_address']) ?><br>
          <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> – <?= e($order['shipping_postal']) ?><br>
          Phone: <?= e($order['shipping_phone']) ?>
        </div>
        <div class="small">
          <div><span class="text-muted">Scheduled Delivery:</span> <strong><?= e($order['delivery_date'] ?: 'Standard') ?></strong></div>
          <div><span class="text-muted">Payment Method:</span> <strong><?= e($order['payment_method']) ?></strong> (<?= e($order['payment_status']) ?>)</div>
          <?php if (!empty($order['transaction_ref'])): ?>
            <div><span class="text-muted">Reference:</span> <code><?= e($order['transaction_ref']) ?></code></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="soft-panel p-4">
        <h6 class="font-serif text-plum mb-3">Amount Breakdown</h6>
        <div class="d-grid gap-2 small">
          <div class="d-flex justify-content-between text-muted"><span>Subtotal</span><span><?= formatPrice((float)$order['subtotal']) ?></span></div>
          <?php if ((float)$order['gift_wrap_total'] > 0): ?>
            <div class="d-flex justify-content-between text-muted"><span>Gift Wrap</span><span><?= formatPrice((float)$order['gift_wrap_total']) ?></span></div>
          <?php endif; ?>
          <?php if ((float)$order['greeting_card_total'] > 0): ?>
            <div class="d-flex justify-content-between text-muted"><span>Greeting Cards</span><span><?= formatPrice((float)$order['greeting_card_total']) ?></span></div>
          <?php endif; ?>
          <?php if ((float)$order['discount_amount'] > 0): ?>
            <div class="d-flex justify-content-between text-success"><span>Discount (<?= e($order['coupon_code']) ?>)</span><span>-<?= formatPrice((float)$order['discount_amount']) ?></span></div>
          <?php endif; ?>
          <div class="d-flex justify-content-between text-muted"><span>Shipping</span><span><?= (float)$order['shipping_fee'] == 0 ? 'FREE' : formatPrice((float)$order['shipping_fee']) ?></span></div>
          <hr class="my-1 border-lavender">
          <div class="d-flex justify-content-between fw-bold fs-6 text-plum"><span>Grand Total</span><span><?= formatPrice((float)$order['total_amount']) ?></span></div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
