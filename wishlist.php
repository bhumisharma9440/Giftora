<?php
require_once __DIR__ . '/includes/auth.php';
requireCustomerLogin();

$pageTitle = 'My Wishlist – Giftora';
$activePage = 'wishlist';
require_once __DIR__ . '/includes/header.php';

$stmt = $pdo->prepare('
  SELECT p.*, c.name AS category_name,
         (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS image_path,
         (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) AS avg_rating
  FROM wishlist w
  INNER JOIN products p ON p.id = w.product_id
  INNER JOIN categories c ON c.id = p.category_id
  WHERE w.user_id = ? AND p.is_active = 1
  ORDER BY w.created_at DESC
');
$stmt->execute([$_SESSION['user_id']]);
$items = $stmt->fetchAll();
$wishlistIds = array_map('intval', array_column($items, 'id'));
?>

<main class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <div class="section-eyebrow">Saved Ideas</div>
      <h1 class="section-title mb-0">My Gift Wishlist (<?= count($items) ?>)</h1>
    </div>
    <a href="<?= e(url('shop.php')) ?>" class="btn btn-outline-plum btn-sm rounded-pill px-3">Explore More</a>
  </div>

  <?php if (empty($items)): ?>
    <!-- Empty Wishlist Illustration -->
    <div class="soft-panel p-5 text-center my-4">
      <svg width="130" height="110" viewBox="0 0 130 110" class="mb-3" aria-hidden="true">
        <path d="M65 95 C65 95, 18 65, 18 36 C18 20, 31 10, 45 10 C55 10, 62 16, 65 22 C68 16, 75 10, 85 10 C99 10, 112 20, 112 36 C112 65, 65 95, 65 95 Z" fill="#F3EEF8" stroke="#7B5EA7" stroke-width="3"/>
      </svg>
      <h3 class="font-serif text-plum">Your wishlist is waiting</h3>
      <p class="text-muted small mb-4">Tap the heart icon on any gift to bookmark favorites for upcoming birthdays and celebrations.</p>
      <a href="<?= e(url('shop.php')) ?>" class="btn btn-plum rounded-pill px-4 py-2">Discover Gifts</a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($items as $product): ?>
        <div class="col-sm-6 col-lg-3">
          <?php include __DIR__ . '/includes/product_card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
