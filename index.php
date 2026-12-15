<?php
$pageTitle = 'Giftora – Curated Online Gift Boutique';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';

$wishlistIds = getUserWishlistIds($pdo);

// Fetch active hero banners
$banners = $pdo->query('SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

// Base product select with primary image & avg rating
$productSelect = '
  SELECT p.*, c.name AS category_name,
         (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS image_path,
         (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) AS avg_rating
  FROM products p
  INNER JOIN categories c ON c.id = p.category_id
  WHERE p.is_active = 1
';

$featuredProducts   = $pdo->query($productSelect . ' AND (p.is_featured = 1 OR p.is_trending = 1) ORDER BY p.is_featured DESC, p.views_count DESC LIMIT 4')->fetchAll();
$newArrivals        = $pdo->query($productSelect . ' AND p.is_new_arrival = 1 ORDER BY p.created_at DESC LIMIT 4')->fetchAll();
$bestsellers        = $pdo->query($productSelect . ' AND p.is_bestseller = 1 ORDER BY p.views_count DESC, p.id ASC LIMIT 4')->fetchAll();

// Customer Testimonials
$testimonials = $pdo->query('
  SELECT r.*, u.full_name, p.name AS product_name
  FROM reviews r
  INNER JOIN users u ON u.id = r.user_id
  INNER JOIN products p ON p.id = r.product_id
  WHERE r.is_approved = 1 AND r.rating >= 4
  ORDER BY r.created_at DESC
  LIMIT 3
')->fetchAll();

// Active coupons for offers strip
$activeCoupons = $pdo->query('SELECT * FROM coupons WHERE is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) ORDER BY id ASC LIMIT 3')->fetchAll();
?>

<main>
  <!-- Hero Banner Carousel -->
  <section class="container pt-4 pb-3">
    <?php if (!empty($banners)): ?>
      <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-inner">
          <?php foreach ($banners as $idx => $b): ?>
            <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
              <div class="hero-banner" style="background: <?= e($b['theme_gradient']) ?>;">
                <div class="row align-items-center g-4 position-relative" style="z-index: 2;">
                  <div class="col-lg-7">
                    <?php if (!empty($b['badge_text'])): ?>
                      <div class="hero-pill mb-3">
                        <i class="fa-solid fa-sparkles"></i> <?= e($b['badge_text']) ?>
                      </div>
                    <?php endif; ?>
                    <h1 class="display-5 fw-semibold mb-3 lh-sm"><?= e($b['title']) ?></h1>
                    <p class="lead opacity-75 mb-4" style="font-size: 1.05rem; max-width: 560px;">
                      <?= e($b['subtitle']) ?>
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                      <a href="<?= e(url($b['cta_link'])) ?>" class="btn btn-light text-plum fw-semibold rounded-pill px-4 py-2">
                        <?= e($b['cta_text']) ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                      </a>
                      <a href="<?= e(url('shop.php?occasion=Birthday')) ?>" class="btn btn-outline-light rounded-pill px-4 py-2">
                        Birthday Picks
                      </a>
                    </div>
                  </div>
                  <div class="col-lg-5">
                    <div class="d-grid gap-3">
                      <div class="hero-glass-card d-flex align-items-center gap-3">
                        <div class="fs-4 text-warning"><i class="fa-solid fa-gift"></i></div>
                        <div>
                          <div class="fw-semibold">Bespoke Lavender &amp; Gold Wrapping</div>
                          <div class="small opacity-75">Choose satin ribbon or velvet keepsake boxes</div>
                        </div>
                      </div>
                      <div class="hero-glass-card d-flex align-items-center gap-3">
                        <div class="fs-4 text-warning"><i class="fa-solid fa-feather-pointed"></i></div>
                        <div>
                          <div class="fw-semibold">Handwritten Greeting Cards</div>
                          <div class="small opacity-75">Personalize every order with recipient name &amp; note</div>
                        </div>
                      </div>
                      <div class="hero-glass-card d-flex align-items-center gap-3">
                        <div class="fs-4 text-warning"><i class="fa-regular fa-calendar-check"></i></div>
                        <div>
                          <div class="fw-semibold">Scheduled Date Delivery</div>
                          <div class="small opacity-75">Pick the exact celebration date at checkout</div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if (count($banners) > 1): ?>
          <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev" style="width: 5%;">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next" style="width: 5%;">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
          </button>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Shop by Categories -->
  <section class="container py-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
      <div>
        <div class="section-eyebrow">Explore By Style</div>
        <h2 class="section-title mb-0">Shop by Categories</h2>
      </div>
      <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-plum rounded-pill btn-sm px-3">View All</a>
    </div>

    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
      <?php foreach ($navCategories as $cat): ?>
        <div class="col">
          <a href="<?= e(url('shop.php?category=' . urlencode($cat['slug']))) ?>" class="category-card">
            <span class="category-icon"><i class="fa-solid <?= e($cat['icon']) ?>"></i></span>
            <span class="fw-semibold small"><?= e($cat['name']) ?></span>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Featured & Trending Gifts -->
  <section class="container py-4">
    <div class="d-flex justify-content-between align-items-end mb-4">
      <div>
        <div class="section-eyebrow">Curated Highlights</div>
        <h2 class="section-title mb-0">Featured &amp; Trending Gifts</h2>
      </div>
      <a href="<?= e(url('shop.php?sort=popular')) ?>" class="btn btn-outline-plum rounded-pill btn-sm px-3">See All</a>
    </div>

    <div class="row g-4">
      <?php foreach ($featuredProducts as $product): ?>
        <div class="col-sm-6 col-lg-3">
          <?php include __DIR__ . '/includes/product_card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Special Occasion Collections -->
  <section class="container py-5">
    <div class="text-center mb-4">
      <div class="section-eyebrow">Celebrate Every Moment</div>
      <h2 class="section-title">Special Occasion Collections</h2>
    </div>
    <div class="row g-4">
      <?php
      $occasions = [
          ['title' => 'Birthday Surprises', 'desc' => 'Candles, plush keepsakes & gourmet hampers made to delight.', 'tag' => 'Birthday', 'icon' => 'fa-cake-candles'],
          ['title' => 'Anniversary Romance', 'desc' => 'Custom star maps, preserved peonies & heirloom mementos.', 'tag' => 'Anniversary', 'icon' => 'fa-heart'],
          ['title' => 'Wedding & Housewarming', 'desc' => 'Artisan ceramic tea sets and elegant luxury gift boxes.', 'tag' => 'Wedding', 'icon' => 'fa-champagne-glasses'],
          ['title' => 'Festive & Corporate', 'desc' => 'Brass diya hampers, saffron teas & executive desk valets.', 'tag' => 'Festival', 'icon' => 'fa-sparkles'],
      ];
      foreach ($occasions as $occ):
      ?>
        <div class="col-md-6 col-lg-3">
          <div class="occasion-banner h-100 d-flex flex-column">
            <div class="category-icon mb-3"><i class="fa-solid <?= $occ['icon'] ?>"></i></div>
            <h5 class="font-serif text-plum"><?= e($occ['title']) ?></h5>
            <p class="small text-muted flex-grow-1"><?= e($occ['desc']) ?></p>
            <a href="<?= e(url('shop.php?occasion=' . urlencode($occ['tag']))) ?>" class="text-decoration-none fw-semibold small text-lavender-dark">
              Explore <?= e($occ['tag']) ?> <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Active Offers & Discounts -->
  <?php if (!empty($activeCoupons)): ?>
  <section class="container py-3">
    <div class="soft-panel p-4 p-md-5 bg-lavender-tint">
      <div class="row align-items-center g-4">
        <div class="col-lg-4">
          <div class="section-eyebrow">Exclusive Savings</div>
          <h3 class="section-title mb-2">Gift More, Save More</h3>
          <p class="small text-muted mb-0">Apply these curated promo codes in your shopping bag to unlock instant discounts.</p>
        </div>
        <div class="col-lg-8">
          <div class="row g-3">
            <?php foreach ($activeCoupons as $c): ?>
              <div class="col-md-4">
                <div class="bg-white rounded-4 p-3 border border-lavender h-100">
                  <span class="badge bg-lavender-tint text-lavender-dark fw-bold mb-2"><?= e($c['code']) ?></span>
                  <div class="fw-bold text-plum">
                    <?= $c['discount_type'] === 'percentage' ? (int)$c['discount_value'] . '% OFF' : formatPrice((float)$c['discount_value']) . ' OFF' ?>
                  </div>
                  <div class="small text-muted mt-1"><?= e($c['description']) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- New Arrivals -->
  <section class="container py-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
      <div>
        <div class="section-eyebrow">Freshly Curated</div>
        <h2 class="section-title mb-0">New Arrivals</h2>
      </div>
      <a href="<?= e(url('shop.php?sort=newest')) ?>" class="btn btn-outline-plum rounded-pill btn-sm px-3">Browse New</a>
    </div>
    <div class="row g-4">
      <?php foreach ($newArrivals as $product): ?>
        <div class="col-sm-6 col-lg-3">
          <?php include __DIR__ . '/includes/product_card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Best-Selling Products -->
  <section class="container py-4">
    <div class="d-flex justify-content-between align-items-end mb-4">
      <div>
        <div class="section-eyebrow">Most Loved</div>
        <h2 class="section-title mb-0">Best-Selling Gifts</h2>
      </div>
      <a href="<?= e(url('shop.php?sort=popular')) ?>" class="btn btn-outline-plum rounded-pill btn-sm px-3">Shop All</a>
    </div>
    <div class="row g-4">
      <?php foreach ($bestsellers as $product): ?>
        <div class="col-sm-6 col-lg-3">
          <?php include __DIR__ . '/includes/product_card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Customer Testimonials -->
  <?php if (!empty($testimonials)): ?>
  <section class="container py-5">
    <div class="text-center mb-4">
      <div class="section-eyebrow">Loved By Gifters</div>
      <h2 class="section-title">What Our Customers Say</h2>
    </div>
    <div class="row g-4">
      <?php foreach ($testimonials as $t): ?>
        <div class="col-md-4">
          <div class="testimonial-card d-flex flex-column">
            <div class="text-warning mb-2">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <i class="fa-<?= $i <= (int)$t['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
              <?php endfor; ?>
            </div>
            <h6 class="fw-bold text-plum mb-2"><?= e($t['title'] ?: 'Verified Gift Review') ?></h6>
            <p class="small text-muted flex-grow-1">“<?= e($t['comment']) ?>”</p>
            <div class="pt-3 border-top border-lavender-soft d-flex justify-content-between align-items-center small">
              <strong class="text-plum"><?= e($t['full_name']) ?></strong>
              <span class="text-muted"><?= e($t['product_name']) ?></span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
