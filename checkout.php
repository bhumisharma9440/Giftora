<?php
require_once __DIR__ . '/includes/auth.php';
requireCustomerLogin();

$pdo = getDB();
$user = currentCustomer($pdo);
$cartItems = getCartItems($pdo);

if (empty($cartItems)) {
    setFlash('warning', 'Your shopping bag is empty.');
    redirect('cart.php');
}

$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
$totals = calculateCartTotals($pdo, $cartItems, $appliedCoupon);

// Saved addresses
$addrStmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
$addrStmt->execute([$user['id']]);
$addresses = $addrStmt->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $selectedAddrId = (int)($_POST['address_id'] ?? 0);
        $paymentMethod  = ($_POST['payment_method'] ?? 'COD') === 'Online Demo' ? 'Online Demo' : 'COD';
        $deliveryDate   = trim((string)($_POST['delivery_date'] ?? date('Y-m-d', strtotime('+3 days'))));
        $orderNotes     = trim(substr((string)($_POST['notes'] ?? ''), 0, 400));

        $shippingName   = '';
        $shippingPhone  = '';
        $shippingAddr   = '';
        $shippingCity   = '';
        $shippingState  = '';
        $shippingPostal = '';
        $usedAddressId  = null;

        if ($selectedAddrId > 0) {
            $aStmt = $pdo->prepare('SELECT * FROM addresses WHERE id = ? AND user_id = ? LIMIT 1');
            $aStmt->execute([$selectedAddrId, $user['id']]);
            $addr = $aStmt->fetch();
            if ($addr) {
                $usedAddressId  = (int)$addr['id'];
                $shippingName   = $addr['recipient_name'];
                $shippingPhone  = $addr['phone'];
                $shippingAddr   = trim($addr['address_line1'] . ($addr['address_line2'] ? ', ' . $addr['address_line2'] : ''));
                $shippingCity   = $addr['city'];
                $shippingState  = $addr['state'];
                $shippingPostal = $addr['postal_code'];
            } else {
                $errors[] = 'Selected address not found.';
            }
        } else {
            $shippingName   = trim((string)($_POST['shipping_name'] ?? ''));
            $shippingPhone  = trim((string)($_POST['shipping_phone'] ?? ''));
            $shippingAddr   = trim((string)($_POST['shipping_address'] ?? ''));
            $shippingCity   = trim((string)($_POST['shipping_city'] ?? ''));
            $shippingState  = trim((string)($_POST['shipping_state'] ?? ''));
            $shippingPostal = trim((string)($_POST['shipping_postal'] ?? ''));

            if ($shippingName === '' || $shippingPhone === '' || $shippingAddr === '' || $shippingCity === '' || $shippingState === '' || $shippingPostal === '') {
                $errors[] = 'Please complete all shipping address fields.';
            }
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                // Save new address if requested
                if ($usedAddressId === null && !empty($_POST['save_address'])) {
                    $saveAddr = $pdo->prepare(
                        'INSERT INTO addresses (user_id, label, recipient_name, phone, address_line1, city, state, postal_code, is_default)
                         VALUES (?, "Gift Delivery", ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $saveAddr->execute([
                        $user['id'],
                        $shippingName,
                        $shippingPhone,
                        $shippingAddr,
                        $shippingCity,
                        $shippingState,
                        $shippingPostal,
                        empty($addresses) ? 1 : 0,
                    ]);
                    $usedAddressId = (int)$pdo->lastInsertId();
                }

                // Verify live stock for every cart item
                foreach ($cartItems as $item) {
                    $stk = $pdo->prepare('SELECT stock_quantity FROM products WHERE id = ?');
                    $stk->execute([$item['product_id']]);
                    $avail = (int)$stk->fetchColumn();
                    if ($avail < (int)$item['quantity']) {
                        throw new RuntimeException('Insufficient stock for "' . $item['name'] . '".');
                    }
                }

                $orderNumber = 'GFT-' . date('Y') . '-' . random_int(10000, 99999);
                $initialStatus = $paymentMethod === 'Online Demo' ? 'Confirmed' : 'Pending';

                $ordIns = $pdo->prepare(
                    'INSERT INTO orders (
                        order_number, user_id, address_id, shipping_name, shipping_phone,
                        shipping_address, shipping_city, shipping_state, shipping_postal,
                        subtotal, discount_amount, gift_wrap_total, greeting_card_total,
                        shipping_fee, total_amount, coupon_code, status, delivery_date, notes
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ordIns->execute([
                    $orderNumber,
                    $user['id'],
                    $usedAddressId,
                    $shippingName,
                    $shippingPhone,
                    $shippingAddr,
                    $shippingCity,
                    $shippingState,
                    $shippingPostal,
                    $totals['subtotal'],
                    $totals['discount'],
                    $totals['wrap_total'],
                    $totals['card_total'],
                    $totals['shipping'],
                    $totals['grand_total'],
                    $totals['coupon']['code'] ?? null,
                    $initialStatus,
                    $deliveryDate !== '' ? $deliveryDate : null,
                    $orderNotes !== '' ? $orderNotes : null,
                ]);
                $orderId = (int)$pdo->lastInsertId();

                // Insert order items, gift customizations, and decrement stock
                $itemIns = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $custIns = $pdo->prepare(
                    'INSERT INTO gift_customization (order_id, order_item_id, recipient_name, gift_message, gift_wrap_style, gift_wrap_fee, greeting_card_type, greeting_card_fee, delivery_date)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stockUpd = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?');

                foreach ($cartItems as $item) {
                    $itemIns->execute([
                        $orderId,
                        $item['product_id'],
                        $item['name'],
                        $item['unit_price'],
                        $item['quantity'],
                        $item['line_subtotal'],
                    ]);
                    $orderItemId = (int)$pdo->lastInsertId();

                    $custIns->execute([
                        $orderId,
                        $orderItemId,
                        $item['recipient_name'] ?: $shippingName,
                        $item['gift_message'],
                        $item['gift_wrap'],
                        $item['gift_wrap_fee'],
                        $item['greeting_card'],
                        $item['greeting_card_fee'],
                        $item['delivery_date'] ?: ($deliveryDate ?: null),
                    ]);

                    $stockUpd->execute([$item['quantity'], $item['product_id']]);
                }

                // Payment record
                $payStatus = $paymentMethod === 'Online Demo' ? 'Paid' : 'Pending';
                $txRef = ($paymentMethod === 'Online Demo' ? 'PAY-GFT-' : 'COD-GFT-') . random_int(100000, 999999);
                $payIns = $pdo->prepare(
                    'INSERT INTO payments (order_id, payment_method, payment_status, transaction_ref, amount, paid_at)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $payIns->execute([
                    $orderId,
                    $paymentMethod,
                    $payStatus,
                    $txRef,
                    $totals['grand_total'],
                    $payStatus === 'Paid' ? date('Y-m-d H:i:s') : null,
                ]);

                // Increment coupon usage
                if (!empty($totals['coupon']['id'])) {
                    $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?')
                        ->execute([$totals['coupon']['id']]);
                }

                // Clear cart
                $cartId = getOrCreateCartId($pdo);
                $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);
                unset($_SESSION['applied_coupon']);

                $pdo->commit();
                redirect('order-success.php?order=' . urlencode($orderNumber));
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $errors[] = 'Could not place order: ' . $ex->getMessage();
            }
        }
    }
}

$pageTitle = 'Checkout – Giftora';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-5">
  <div class="mb-4">
    <div class="section-eyebrow">Secure Checkout</div>
    <h1 class="section-title mb-0">Complete Your Gift Order</h1>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4">
      <ul class="mb-0 small">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" class="row g-4">
    <?= csrfField() ?>
    <div class="col-lg-8">
      <!-- 1. Shipping Address -->
      <div class="soft-panel p-4 mb-4">
        <h5 class="font-serif text-plum mb-3"><i class="fa-solid fa-location-dot me-2 text-lavender-dark"></i>1. Delivery Address</h5>

        <?php if (!empty($addresses)): ?>
          <div class="row g-3 mb-3">
            <?php foreach ($addresses as $i => $addr): ?>
              <div class="col-md-6">
                <label class="d-block p-3 rounded-4 border border-lavender bg-cream h-100" style="cursor:pointer;">
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="address_id" value="<?= (int)$addr['id'] ?>" <?= $i === 0 ? 'checked' : '' ?> onchange="toggleNewAddress(false)">
                    <span class="fw-bold text-plum small"><?= e($addr['label']) ?> · <?= e($addr['recipient_name']) ?></span>
                  </div>
                  <div class="small text-muted mt-1 ps-4">
                    <?= e($addr['address_line1']) ?><?= $addr['address_line2'] ? ', ' . e($addr['address_line2']) : '' ?><br>
                    <?= e($addr['city']) ?>, <?= e($addr['state']) ?> – <?= e($addr['postal_code']) ?><br>
                    Phone: <?= e($addr['phone']) ?>
                  </div>
                </label>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="form-check mb-3">
            <input class="form-check-input" type="radio" name="address_id" id="useNewAddressRadio" value="0" onchange="toggleNewAddress(true)">
            <label class="form-check-label small fw-semibold text-lavender-dark" for="useNewAddressRadio">
              + Ship to a different / recipient address
            </label>
          </div>
        <?php else: ?>
          <input type="hidden" name="address_id" value="0">
        <?php endif; ?>

        <div id="newAddressFields" style="<?= !empty($addresses) ? 'display:none;' : '' ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Recipient Full Name</label>
              <input type="text" name="shipping_name" class="form-control rounded-3" value="<?= e($user['full_name']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Phone Number</label>
              <input type="text" name="shipping_phone" class="form-control rounded-3" value="<?= e($user['phone'] ?? '') ?>" placeholder="+91 98765 43210">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Street Address</label>
              <input type="text" name="shipping_address" class="form-control rounded-3" placeholder="House / Flat, Street, Landmark">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">City</label>
              <input type="text" name="shipping_city" class="form-control rounded-3">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">State</label>
              <input type="text" name="shipping_state" class="form-control rounded-3">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Postal Code</label>
              <input type="text" name="shipping_postal" class="form-control rounded-3">
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="save_address" value="1" id="saveAddrCheck" checked>
                <label class="form-check-label small" for="saveAddrCheck">Save this address to my account</label>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Delivery Schedule & Notes -->
      <div class="soft-panel p-4 mb-4">
        <h5 class="font-serif text-plum mb-3"><i class="fa-regular fa-calendar me-2 text-lavender-dark"></i>2. Delivery Date &amp; Instructions</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Preferred Delivery Date</label>
            <input type="date" name="delivery_date" class="form-control rounded-3" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Delivery Instructions (Optional)</label>
            <input type="text" name="notes" class="form-control rounded-3" placeholder="e.g. Call before delivery / Surprise gift">
          </div>
        </div>
      </div>

      <!-- 3. Payment Method -->
      <div class="soft-panel p-4">
        <h5 class="font-serif text-plum mb-3"><i class="fa-regular fa-credit-card me-2 text-lavender-dark"></i>3. Payment Method</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="d-block p-3 rounded-4 border border-lavender bg-cream h-100" style="cursor:pointer;">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="payment_method" value="COD" checked>
                <span class="fw-bold text-plum small"><i class="fa-solid fa-money-bill-wave me-1 text-success"></i>Cash on Delivery (COD)</span>
              </div>
              <p class="small text-muted mb-0 mt-1 ps-4">Pay conveniently in cash or UPI upon delivery.</p>
            </label>
          </div>
          <div class="col-md-6">
            <label class="d-block p-3 rounded-4 border border-lavender bg-lavender-tint h-100" style="cursor:pointer;">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="payment_method" value="Online Demo">
                <span class="fw-bold text-plum small"><i class="fa-solid fa-shield-halved me-1 text-lavender-dark"></i>Online Payment (Instant Demo)</span>
              </div>
              <p class="small text-muted mb-0 mt-1 ps-4">Simulated UPI / Card gateway — marks order Paid &amp; Confirmed immediately.</p>
            </label>
          </div>
        </div>
      </div>
    </div>

    <!-- Order Review Sidebar -->
    <div class="col-lg-4">
      <div class="soft-panel p-4 sticky-lg-top" style="top: 96px;">
        <h5 class="font-serif text-plum mb-3">Order Summary (<?= count($cartItems) ?>)</h5>
        <div class="d-grid gap-2 mb-3">
          <?php foreach ($cartItems as $item): ?>
            <div class="d-flex justify-content-between small">
              <span class="text-truncate pe-2"><?= e($item['name']) ?> &times; <?= (int)$item['quantity'] ?></span>
              <span class="fw-semibold text-nowrap"><?= formatPrice($item['line_total']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <hr class="border-lavender">
        <div class="d-grid gap-2 small">
          <div class="d-flex justify-content-between text-muted"><span>Subtotal</span><span><?= formatPrice($totals['subtotal']) ?></span></div>
          <?php if ($totals['wrap_total'] > 0): ?>
            <div class="d-flex justify-content-between text-muted"><span>Gift Wrap</span><span><?= formatPrice($totals['wrap_total']) ?></span></div>
          <?php endif; ?>
          <?php if ($totals['card_total'] > 0): ?>
            <div class="d-flex justify-content-between text-muted"><span>Greeting Cards</span><span><?= formatPrice($totals['card_total']) ?></span></div>
          <?php endif; ?>
          <?php if ($totals['discount'] > 0): ?>
            <div class="d-flex justify-content-between text-success fw-semibold"><span>Discount</span><span>-<?= formatPrice($totals['discount']) ?></span></div>
          <?php endif; ?>
          <div class="d-flex justify-content-between text-muted">
            <span>Shipping</span>
            <span><?= $totals['shipping'] == 0 ? 'FREE' : formatPrice($totals['shipping']) ?></span>
          </div>
          <hr class="border-lavender my-1">
          <div class="d-flex justify-content-between fs-5 fw-bold text-plum">
            <span>Payable Total</span>
            <span><?= formatPrice($totals['grand_total']) ?></span>
          </div>
        </div>

        <button type="submit" class="btn btn-plum w-100 rounded-pill py-2 mt-4">
          <i class="fa-solid fa-lock me-2"></i>Place Gift Order
        </button>
      </div>
    </div>
  </form>
</main>

<script>
function toggleNewAddress(show) {
  const el = document.getElementById('newAddressFields');
  if (el) el.style.display = show ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
