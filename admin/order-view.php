<?php
$adminPage = 'orders';
$adminTitle = 'Manage Order – Giftora Admin';
$adminHeading = 'Order Details & Status Update';
require_once __DIR__ . '/includes/admin_header.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
  SELECT o.*, u.full_name AS customer_name, u.email AS customer_email, p.payment_method, p.payment_status, p.transaction_ref
  FROM orders o
  INNER JOIN users u ON u.id = o.user_id
  LEFT JOIN payments p ON p.order_id = o.id
  WHERE o.id = ? LIMIT 1
');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('warning', 'Order not found.');
    redirect('admin/orders.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $newStatus = $_POST['status'] ?? $order['status'];
    $payStatus = $_POST['payment_status'] ?? $order['payment_status'];
    if (in_array($newStatus, ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'], true)) {
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
    }
    if (in_array($payStatus, ['Pending', 'Paid', 'Failed', 'Refunded'], true)) {
        $pdo->prepare('UPDATE payments SET payment_status = ?, paid_at = IF(? = "Paid" AND paid_at IS NULL, NOW(), paid_at) WHERE order_id = ?')
            ->execute([$payStatus, $payStatus, $id]);
    }
    setFlash('success', 'Order ' . $order['order_number'] . ' updated to ' . $newStatus . '.');
    redirect('admin/order-view.php?id=' . $id);
}

$itemsStmt = $pdo->prepare('
  SELECT oi.*, gc.recipient_name, gc.gift_message, gc.gift_wrap_style, gc.greeting_card_type
  FROM order_items oi
  LEFT JOIN gift_customization gc ON gc.order_item_id = oi.id
  WHERE oi.order_id = ?
');
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <a href="<?= e(url('admin/orders.php')) ?>" class="small text-decoration-none">&larr; Back to Orders</a>
    <h5 class="fw-bold mb-0 mt-1">Order <?= e($order['order_number']) ?></h5>
  </div>
  <a href="<?= e(url('customer/invoice.php?id=' . $id)) ?>" target="_blank" class="btn btn-outline-dark btn-sm rounded-pill px-3">
    <i class="fa-solid fa-print me-1"></i>Print Invoice
  </a>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="admin-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Ordered Gifts &amp; Customization</h6>
      <?php foreach ($items as $idx => $it): ?>
        <div class="<?= $idx > 0 ? 'pt-3 mt-3 border-top' : '' ?>">
          <div class="d-flex justify-content-between small">
            <div>
              <strong><?= e($it['product_name']) ?></strong>
              <div class="text-muted">Qty: <?= (int)$it['quantity'] ?> &times; <?= formatPrice((float)$it['unit_price']) ?></div>
            </div>
            <strong><?= formatPrice((float)$it['line_total']) ?></strong>
          </div>
          <div class="small bg-light p-2 px-3 rounded-3 mt-2">
            Recipient: <strong><?= e($it['recipient_name'] ?: $order['shipping_name']) ?></strong> ·
            Wrap: <strong><?= e($it['gift_wrap_style'] ?: 'None') ?></strong> ·
            Card: <strong><?= e($it['greeting_card_type'] ?: 'None') ?></strong>
            <?php if (!empty($it['gift_message'])): ?>
              <div class="fst-italic text-muted mt-1">“<?= e($it['gift_message']) ?>”</div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="admin-card p-4 small">
      <h6 class="fw-bold mb-3">Shipping &amp; Customer Info</h6>
      <div class="row">
        <div class="col-md-6">
          <div class="text-muted">Customer</div>
          <strong><?= e($order['customer_name']) ?></strong><br><?= e($order['customer_email']) ?>
        </div>
        <div class="col-md-6">
          <div class="text-muted">Ship To</div>
          <strong><?= e($order['shipping_name']) ?></strong> (<?= e($order['shipping_phone']) ?>)<br>
          <?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> – <?= e($order['shipping_postal']) ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="admin-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Update Status</h6>
      <form method="post" class="d-grid gap-3">
        <?= csrfField() ?>
        <div>
          <label class="form-label small fw-semibold">Order Status</label>
          <select name="status" class="form-select form-select-sm">
            <?php foreach (['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label small fw-semibold">Payment Status (<?= e($order['payment_method']) ?>)</label>
          <select name="payment_status" class="form-select form-select-sm">
            <?php foreach (['Pending', 'Paid', 'Failed', 'Refunded'] as $ps): ?>
              <option value="<?= e($ps) ?>" <?= $order['payment_status'] === $ps ? 'selected' : '' ?>><?= e($ps) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-dark btn-sm rounded-pill">Save Status</button>
      </form>
    </div>

    <div class="admin-card p-4 small">
      <h6 class="fw-bold mb-2">Totals</h6>
      <div class="d-flex justify-content-between text-muted"><span>Subtotal</span><span><?= formatPrice((float)$order['subtotal']) ?></span></div>
      <div class="d-flex justify-content-between text-muted"><span>Wrap &amp; Cards</span><span><?= formatPrice((float)$order['gift_wrap_total'] + (float)$order['greeting_card_total']) ?></span></div>
      <div class="d-flex justify-content-between text-success"><span>Discount</span><span>-<?= formatPrice((float)$order['discount_amount']) ?></span></div>
      <div class="d-flex justify-content-between text-muted"><span>Shipping</span><span><?= formatPrice((float)$order['shipping_fee']) ?></span></div>
      <hr class="my-2">
      <div class="d-flex justify-content-between fw-bold fs-6"><span>Total</span><span><?= formatPrice((float)$order['total_amount']) ?></span></div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
