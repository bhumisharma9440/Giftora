<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = getDB();

$slug = trim((string)($_GET['slug'] ?? ''));
$id   = (int)($_GET['id'] ?? 0);

if ($slug !== '') {
    $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.is_active = 1 LIMIT 1');
    $stmt->execute([$slug]);
} else {
    $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.is_active = 1 LIMIT 1');
    $stmt->execute([$id]);
}
$product = $stmt->fetch();

if (!$product) {
    setFlash('warning', 'Gift item not found.');
    redirect('shop.php');
}

// Increment views counter
$pdo->prepare('UPDATE products SET views_count = views_count + 1 WHERE id = ?')->execute([$product['id']]);

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'submit_review') {
    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid security token.');
        redirect('product.php?slug=' . urlencode($product['slug']));
    }
    requireCustomerLogin();
    $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $title   = trim(substr((string)($_POST['title'] ?? ''), 0, 140));
    $comment = trim((string)($_POST['comment'] ?? ''));

    if ($comment === '') {
        setFlash('danger', 'Please write a short comment for your review.');
    } else {
        $ins = $pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, title, comment, is_approved) VALUES (?, ?, ?, ?, ?, 1)');
        $ins->execute([$product['id'], $_SESSION['user_id'], $rating, $title ?: 'Customer Review', $comment]);
        setFlash('success', 'Thank you! Your review has been published.');
    }
    redirect('product.php?slug=' . urlencode($product['slug']) . '#reviews');
}

// Product Images
$imgStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC');
$imgStmt->execute([$product['id']]);
$images = $imgStmt->fetchAll();
if (empty($images)) {
    $images = [['image_path' => 'assets/images/products/candles.svg', 'alt_text' => $product['name']]];
}

// Approved Reviews
$revStmt = $pdo->prepare('
  SELECT r.*, u.full_name
  FROM reviews r
  INNER JOIN users u ON u.id = r.user_id
  WHERE r.product_id = ? AND r.is_approved = 1
  ORDER BY r.created_at DESC
');
$revStmt->execute([$product['id']]);
$reviews = $revStmt->fetchAll();

$avgRating = 0;
if (!empty($reviews)) {
    $avgRating = array_sum(array_column($reviews, 'rating')) / count($reviews);
}

// Occasion-Based Recommendations
$recStmt = $pdo->prepare('
  SELECT p.*, c.name AS category_name,
         (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS image_path,
         (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) AS avg_rating
  FROM products p
  INNER JOIN categories c ON c.id = p.category_id
  WHERE p.is_active = 1 AND p.id != ? AND (p.occasion_tag = ? OR p.category_id = ?)
  ORDER BY p.is_featured DESC, p.id DESC
  LIMIT 4
');
$recStmt->execute([$product['id'], $product['occasion_tag'], $product['category_id']]);
$recommended = $recStmt->fetchAll();

$effPrice = effectivePrice($product);
$discPct  = discountPercent($product);
$wishlistIds = getUserWishlistIds($pdo);
$inWishlist = in_array((int)$product['id'], $wishlistIds, true);
$defaultDelivery = date('Y-m-d', strtotime('+3 days'));

$pageTitle = $product['name'] . ' – Giftora';
$activePage = 'shop';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-5">
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>" class="text-decoration-none text-lavender-dark">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= e(url('shop.php?category=' . urlencode($product['category_slug']))) ?>" class="text-decoration-none text-lavender-dark"><?= e($product['category_name']) ?></a></li>
      <li class="breadcrumb-item active text-muted" aria-current="page"><?= e($product['name']) ?></li>
    </ol>
  </nav>

  <div class="soft-panel p-4 p-lg-5 mb-5">
    <div class="row g-5">
      <!-- Left: Product Gallery -->
      <div class="col-lg-5">
        <div class="rounded-4 overflow-hidden border border-lavender bg-lavender-tint mb-3">
          <img id="mainProductImg" src="<?= e(url($images[0]['image_path'])) ?>" alt="<?= e($product['name']) ?>" class="w-100" style="max-height: 410px; object-fit: cover;">
        </div>
        <?php if (count($images) > 1): ?>
          <div class="d-flex gap-2 flex-wrap">
            <?php foreach ($images as $im): ?>
              <button type="button" class="p-0 border border-lavender rounded-3 overflow-hidden bg-white" style="width: 72px; height: 72px;"
                      onclick="document.getElementById('mainProductImg').src='<?= e(url($im['image_path'])) ?>'">
                <img src="<?= e(url($im['image_path'])) ?>" alt="<?= e($im['alt_text'] ?? $product['name']) ?>" class="w-100 h-100" style="object-fit: cover;">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="row g-2 mt-3 text-center small text-muted">
          <div class="col-4"><div class="p-2 rounded-3 bg-cream border border-lavender"><i class="fa-solid fa-shield-heart text-lavender-dark d-block mb-1"></i>Curated Quality</div></div>
          <div class="col-4"><div class="p-2 rounded-3 bg-cream border border-lavender"><i class="fa-solid fa-truck-fast text-lavender-dark d-block mb-1"></i>Express Dispatch</div></div>
          <div class="col-4"><div class="p-2 rounded-3 bg-cream border border-lavender"><i class="fa-solid fa-gift text-lavender-dark d-block mb-1"></i>Gift-Ready Box</div></div>
        </div>
      </div>

      <!-- Right: Details & Gift Customization -->
      <div class="col-lg-7">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <span class="badge bg-lavender-tint text-lavender-dark rounded-pill px-3 py-2"><?= e($product['category_name']) ?></span>
          <span class="badge bg-cream text-plum border border-lavender rounded-pill px-3 py-2"><i class="fa-solid fa-sparkles me-1"></i><?= e($product['occasion_tag']) ?></span>
          <span class="small text-muted ms-auto">SKU: <?= e($product['sku']) ?></span>
        </div>

        <h1 class="font-serif text-plum mb-2"><?= e($product['name']) ?></h1>

        <div class="d-flex align-items-center gap-3 mb-3 small">
          <div class="text-warning">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <i class="fa-<?= $i <= round($avgRating) ? 'solid' : 'regular' ?> fa-star"></i>
            <?php endfor; ?>
          </div>
          <a href="#reviews" class="text-muted text-decoration-none"><?= count($reviews) ?> Customer Reviews</a>
          <?php if ((int)$product['stock_quantity'] > 0): ?>
            <span class="badge bg-success-subtle text-success-emphasis rounded-pill">
              In Stock (<?= (int)$product['stock_quantity'] ?> left)
            </span>
          <?php else: ?>
            <span class="badge bg-danger-subtle text-danger-emphasis rounded-pill">Out of Stock</span>
          <?php endif; ?>
        </div>

        <div class="d-flex align-items-baseline gap-2 mb-3">
          <span class="fs-2 fw-bold text-plum"><?= formatPrice($effPrice) ?></span>
          <?php if ($discPct > 0): ?>
            <span class="fs-5 text-muted text-decoration-line-through"><?= formatPrice((float)$product['price']) ?></span>
            <span class="badge-discount">Save <?= $discPct ?>%</span>
          <?php endif; ?>
        </div>

        <p class="text-muted mb-4"><?= nl2br(e($product['description'])) ?></p>

        <!-- Gift Customization & Add to Cart Form -->
        <?php if ((int)$product['stock_quantity'] > 0): ?>
          <form method="post" action="<?= e(url('api/cart_action.php')) ?>" class="p-4 rounded-4 bg-cream border border-lavender">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

            <h6 class="font-serif text-plum fw-bold mb-3"><i class="fa-solid fa-wand-magic-sparkles me-2 text-lavender-dark"></i>Personalize Your Gift</h6>

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold" for="giftWrapSelect">Gift Wrapping</label>
                <select name="gift_wrap" id="giftWrapSelect" class="form-select form-select-sm rounded-3">
                  <?php foreach (GIFT_WRAP_OPTIONS as $label => $fee): ?>
                    <option value="<?= e($label) ?>" data-fee="<?= $fee ?>">
                      <?= e($label) ?> <?= $fee > 0 ? '(+' . formatPrice($fee) . ')' : '(Included)' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold" for="greetingCardSelect">Special Greeting Card</label>
                <select name="greeting_card" id="greetingCardSelect" class="form-select form-select-sm rounded-3">
                  <?php foreach (GREETING_CARD_OPTIONS as $label => $fee): ?>
                    <option value="<?= e($label) ?>" data-fee="<?= $fee ?>">
                      <?= e($label) ?><?= $fee > 0 ? ' (+' . formatPrice($fee) . ')' : '' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold" for="recipientNameInput">Recipient Name (Optional)</label>
                <input type="text" name="recipient_name" id="recipientNameInput" class="form-control form-control-sm rounded-3" placeholder="e.g. Aarav Sharma" maxlength="120">
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold" for="deliveryDateInput">Preferred Delivery Date</label>
                <input type="date" name="delivery_date" id="deliveryDateInput" class="form-control form-control-sm rounded-3" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($defaultDelivery) ?>">
              </div>

              <div class="col-12">
                <label class="form-label small fw-semibold" for="giftMessageInput">Personalized Gift Message</label>
                <textarea name="gift_message" id="giftMessageInput" rows="2" maxlength="300" class="form-control form-control-sm rounded-3" placeholder="Write a warm note for your recipient..."></textarea>
                <div class="mt-2 p-2 px-3 rounded-3 bg-white border border-lavender small fst-italic text-muted" id="giftNotePreview">
                  Your heartfelt note will be printed on our cream linen card...
                </div>
              </div>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4 pt-3 border-top border-lavender">
              <div class="d-flex align-items-center gap-2">
                <label for="productQtyInput" class="small fw-semibold mb-0">Qty:</label>
                <input type="number" name="quantity" id="productQtyInput" class="form-control form-control-sm text-center rounded-pill" style="width: 74px;" value="1" min="1" max="<?= (int)$product['stock_quantity'] ?>">
              </div>

              <div class="d-flex align-items-center gap-2 flex-grow-1 justify-content-end">
                <button type="submit" class="btn btn-plum rounded-pill px-4 py-2">
                  <i class="fa-solid fa-bag-shopping me-2"></i>Add to Bag · <span id="liveProductTotal" data-base-price="<?= $effPrice ?>"><?= formatPrice($effPrice) ?></span>
                </button>
                <button type="button" class="btn btn-outline-plum rounded-circle wishlist-toggle-btn position-static <?= $inWishlist ? 'active' : '' ?>" data-product-id="<?= (int)$product['id'] ?>" style="width: 44px; height: 44px;">
                  <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>
              </div>
            </div>
          </form>
        <?php else: ?>
          <div class="alert alert-secondary rounded-4">This gift is currently out of stock. Save it to your wishlist to check back soon.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Reviews Section -->
  <section id="reviews" class="row g-4 mb-5">
    <div class="col-lg-7">
      <div class="soft-panel p-4 h-100">
        <h4 class="font-serif text-plum mb-3">Customer Reviews (<?= count($reviews) ?>)</h4>
        <?php if (empty($reviews)): ?>
          <p class="text-muted small">Be the first to review this gift!</p>
        <?php else: ?>
          <div class="d-grid gap-3">
            <?php foreach ($reviews as $rev): ?>
              <div class="p-3 rounded-4 bg-cream border border-lavender">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <strong class="small text-plum"><?= e($rev['full_name']) ?></strong>
                  <span class="small text-muted"><?= date('d M Y', strtotime($rev['created_at'])) ?></span>
                </div>
                <div class="text-warning small mb-1">
                  <?php for ($i = 1; $i <= 5; $i++): ?>
                    <i class="fa-<?= $i <= (int)$rev['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                  <?php endfor; ?>
                </div>
                <div class="fw-semibold small mb-1"><?= e($rev['title']) ?></div>
                <p class="small text-muted mb-0"><?= nl2br(e($rev['comment'])) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="soft-panel p-4 h-100">
        <h5 class="font-serif text-plum mb-3">Write a Review</h5>
        <?php if (isCustomerLoggedIn()): ?>
          <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="form_action" value="submit_review">
            <div class="mb-3">
              <label class="form-label small fw-semibold">Rating</label>
              <select name="rating" class="form-select form-select-sm rounded-3">
                <option value="5">★★★★★ (5 – Loved it!)</option>
                <option value="4">★★★★☆ (4 – Great gift)</option>
                <option value="3">★★★☆☆ (3 – Good)</option>
                <option value="2">★★☆☆☆ (2 – Fair)</option>
                <option value="1">★☆☆☆☆ (1 – Needs improvement)</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Review Headline</label>
              <input type="text" name="title" class="form-control form-control-sm rounded-3" placeholder="e.g. Beautiful wrapping & quick delivery" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Your Experience</label>
              <textarea name="comment" rows="3" class="form-control form-control-sm rounded-3" placeholder="Tell other gifters what you loved..." required></textarea>
            </div>
            <button type="submit" class="btn btn-plum btn-sm rounded-pill px-4">Submit Review</button>
          </form>
        <?php else: ?>
          <p class="small text-muted mb-3">Sign in to share your gifting experience and help other shoppers.</p>
          <a href="<?= e(url('customer/login.php')) ?>" class="btn btn-outline-plum btn-sm rounded-pill px-4">Sign In to Review</a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Occasion-Based Recommendations -->
  <?php if (!empty($recommended)): ?>
    <section>
      <div class="section-eyebrow">You May Also Love</div>
      <h3 class="section-title mb-4">Recommended for <?= e($product['occasion_tag']) ?></h3>
      <div class="row g-4">
        <?php foreach ($recommended as $rec): $product = $rec; ?>
          <div class="col-sm-6 col-lg-3">
            <?php include __DIR__ . '/includes/product_card.php'; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
