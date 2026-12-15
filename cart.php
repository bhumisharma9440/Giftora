<?php
$pageTitle = 'Your Gift Bag – Giftora';
$activePage = 'cart';
require_once __DIR__ . '/includes/header.php';

$cartItems = getCartItems($pdo);
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
$totals = calculateCartTotals($pdo, $cartItems, $appliedCoupon);

// If coupon became invalid (e.g. subtotal dropped), clear it
if ($appliedCoupon && !$totals['coupon']) {
    unset($_SESSION['applied_coupon']);
    $appliedCoupon = null;
}

$remainingFreeShip = max(0, FREE_SHIPPING_THRESHOLD - $totals['subtotal']);
$shipPct = min(100, (int)round(($totals['subtotal'] / FREE_SHIPPING_THRESHOLD) * 100));
?>

<main class="container py-5">
  <div class="mb-4">
    <div class="section-eyebrow">Giftora Checkout</div>
    <h1 class="section-title mb-0">Your Shopping Bag</h1>
  </div>

  <?php if (empty($cartItems)): ?>
    <!-- Empty Cart Illustration -->
    <div class="soft-panel p-5 text-center my-4">
      <svg width="140" height="120" viewBox="0 0 140 120" class="mb-3" aria-hidden="true">
        <rect x="28" y="38" width="84" height="66" rx="14" fill="#F3EEF8" stroke="#7B5EA7" stroke-width="3"/>
        <path d="M50 38 C50 18, 90 18, 90 38" fill="none" stroke="#5B3E69" stroke-width="4" stroke-linecap="round"/>
        <circle cx="70" cy="70" r="14" fill="#E6D9F2"/>
        <path d="M64 70 H76 M70 64 V76" stroke="#5B3E69" stroke-width="2.5" stroke-linecap="round"/>
      </svg>
      <h3 class="font-serif text-plum">Your gift bag is empty</h3>
      <p class="text-muted small mb-4">Explore our curated hampers, preserved flowers, and personalized keepsakes to start gifting.</p>
      <a href="<?= e(url('shop.php')) ?>" class="btn btn-plum rounded-pill px-4 py-2">Start Shopping</a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <!-- Cart Items -->
      <div class="col-lg-8">
        <!-- Free shipping progress -->
        <div class="soft-panel p-3 px-4 mb-3 bg-lavender-tint">
          <div class="d-flex justify-content-between align-items-center small mb-2">
            <span>
              <i class="fa-solid fa-truck-fast text-lavender-dark me-2"></i>
              <?php if ($remainingFreeShip <= 0): ?>
                <strong>Congratulations!</strong> You’ve unlocked Free Express Delivery.
              <?php else: ?>
                Add <strong><?= formatPrice($remainingFreeShip) ?></strong> more for Free Express Delivery!
              <?php endif; ?>
            </span>
            <span class="fw-semibold text-plum"><?= $shipPct ?>%</span>
          </div>
          <div class="progress rounded-pill" style="height: 7px;">
            <div class="progress-bar" style="width: <?= $shipPct ?>%; background-color: var(--plum);"></div>
          </div>
        </div>

        <div class="soft-panel p-4">
          <?php foreach ($cartItems as $idx => $item): ?>
            <div class="d-flex flex-column flex-sm-row gap-3 <?= $idx > 0 ? 'pt-4 mt-4 border-top border-lavender' : '' ?>">
              <a href="<?= e(url('product.php?slug=' . urlencode($item['slug']))) ?>" class="flex-shrink-0">
                <img src="<?= e(url($item['image_path'])) ?>" alt="<?= e($item['name']) ?>" class="rounded-4 border border-lavender" style="width: 108px; height: 108px; object-fit: cover;">
              </a>
              <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <h6 class="font-serif text-plum mb-1">
                      <a href="<?= e(url('product.php?slug=' . urlencode($item['slug']))) ?>" class="text-decoration-none text-plum"><?= e($item['name']) ?></a>
                    </h6>
                    <div class="small text-muted">Unit Price: <?= formatPrice($item['unit_price']) ?></div>
                  </div>
                  <div class="fw-bold text-plum"><?= formatPrice($item['line_total']) ?></div>
                </div>

                <!-- Gift Customization Badges -->
                <div class="d-flex flex-wrap gap-2 mt-2 small">
                  <?php if ($item['gift_wrap'] !== 'None'): ?>
                    <span class="badge bg-lavender-tint text-plum border border-lavender fw-normal">
                      <i class="fa-solid fa-gift me-1"></i>Wrap: <?= e($item['gift_wrap']) ?> (+<?= formatPrice((float)$item['gift_wrap_fee']) ?>)
                    </span>
                  <?php endif; ?>
                  <?php if ($item['greeting_card'] !== 'None'): ?>
                    <span class="badge bg-cream text-plum border border-lavender fw-normal">
                      <i class="fa-regular fa-envelope me-1"></i>Card: <?= e($item['greeting_card']) ?> (+<?= formatPrice((float)$item['greeting_card_fee']) ?>)
                    </span>
                  <?php endif; ?>
                  <?php if (!empty($item['recipient_name'])): ?>
                    <span class="badge bg-light text-dark border fw-normal">For: <?= e($item['recipient_name']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($item['delivery_date'])): ?>
                    <span class="badge bg-light text-dark border fw-normal">Date: <?= e($item['delivery_date']) ?></span>
                  <?php endif; ?>
                </div>
                <?php if (!empty($item['gift_message'])): ?>
                  <div class="small fst-italic text-muted mt-2 p-2 rounded-3 bg-cream">“<?= e($item['gift_message']) ?>”</div>
                <?php endif; ?>

                <!-- Quantity & Remove Controls -->
                <div class="d-flex align-items-center justify-content-between mt-3">
                  <form method="post" action="<?= e(url('api/cart_action.php')) ?>" class="d-flex align-items-center gap-2">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                    <label class="small text-muted">Qty</label>
                    <input type="number" name="quantity" value="<?= (int)$item['quantity'] ?>" min="1" max="<?= (int)$item['stock_quantity'] ?>" class="form-control form-control-sm text-center rounded-pill" style="width: 68px;">
                    <button type="submit" class="btn btn-outline-plum btn-sm rounded-pill px-3">Update</button>
                  </form>

                  <form method="post" action="<?= e(url('api/cart_action.php')) ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                    <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none p-0">
                      <i class="fa-regular fa-trash-can me-1"></i>Remove
                    </button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Order Summary & Coupon -->
      <div class="col-lg-4">
        <div class="soft-panel p-4 sticky-lg-top" style="top: 96px;">
          <h5 class="font-serif text-plum mb-3">Order Summary</h5>

          <!-- Coupon Form -->
          <?php if ($appliedCoupon): ?>
            <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 bg-success-subtle text-success-emphasis small mb-3">
              <span><i class="fa-solid fa-tag me-1"></i><strong><?= e($appliedCoupon) ?></strong> applied</span>
              <form method="post" action="<?= e(url('api/cart_action.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="remove_coupon">
                <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Remove</button>
              </form>
            </div>
          <?php else: ?>
            <form method="post" action="<?= e(url('api/cart_action.php')) ?>" class="input-group input-group-sm mb-3">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="apply_coupon">
              <input type="text" name="coupon_code" class="form-control rounded-start-pill text-uppercase" placeholder="Coupon (GIFTORA10)" required>
              <button type="submit" class="btn btn-plum rounded-end-pill px-3">Apply</button>
            </form>
          <?php endif; ?>

          <div class="d-grid gap-2 small">
            <div class="d-flex justify-content-between text-muted">
              <span>Gifts Subtotal</span>
              <span><?= formatPrice($totals['subtotal']) ?></span>
            </div>
            <?php if ($totals['wrap_total'] > 0): ?>
              <div class="d-flex justify-content-between text-muted">
                <span>Gift Wrapping</span>
                <span><?= formatPrice($totals['wrap_total']) ?></span>
              </div>
            <?php endif; ?>
            <?php if ($totals['card_total'] > 0): ?>
              <div class="d-flex justify-content-between text-muted">
                <span>Greeting Cards</span>
                <span><?= formatPrice($totals['card_total']) ?></span>
              </div>
            <?php endif; ?>
            <?php if ($totals['discount'] > 0): ?>
              <div class="d-flex justify-content-between text-success fw-semibold">
                <span>Coupon Discount</span>
                <span>-<?= formatPrice($totals['discount']) ?></span>
              </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between text-muted">
              <span>Express Shipping</span>
              <span><?= $totals['shipping'] == 0 ? '<span class="text-success fw-semibold">FREE</span>' : formatPrice($totals['shipping']) ?></span>
            </div>
            <hr class="border-lavender my-2">
            <div class="d-flex justify-content-between fs-5 fw-bold text-plum">
              <span>Total</span>
              <span><?= formatPrice($totals['grand_total']) ?></span>
            </div>
          </div>

          <a href="<?= e(url('checkout.php')) ?>" class="btn btn-plum w-100 rounded-pill py-2 mt-4">
            Proceed to Checkout <i class="fa-solid fa-arrow-right ms-1"></i>
          </a>
          <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-plum w-100 rounded-pill py-2 mt-2 btn-sm">
            Continue Shopping
          </a>
        </div>
      </div>
    </div>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
