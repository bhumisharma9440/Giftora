<?php
require_once __DIR__ . '/auth.php';
$pdo = getDB();
$customer = currentCustomer($pdo);
$cartCount = getCartCount($pdo);
$wishlistCount = getWishlistCount($pdo);
$navCategories = $pdo->query('SELECT id, name, slug, icon FROM categories WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
$flash = getFlash();
$pageTitle = $pageTitle ?? 'Giftora – Curated Online Gift Boutique';
$activePage = $activePage ?? '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
  <meta name="base-url" content="<?= e(BASE_URL) ?>">

  <!-- Google Fonts: Playfair Display & Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 & Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

  <!-- Giftora Custom Theme -->
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>

<!-- Top Announcement Bar -->
<div class="giftora-topbar text-center py-2 px-3">
  <span><i class="fa-solid fa-sparkles me-1"></i> Complimentary Express Delivery above <?= formatPrice(FREE_SHIPPING_THRESHOLD) ?></span>
  <span class="mx-2 opacity-50">|</span>
  <span>Use <strong>GIFTORA10</strong> for 10% OFF or <strong>FESTIVE20</strong> for 20% OFF</span>
</div>

<!-- Main Navbar -->
<nav class="navbar navbar-expand-lg giftora-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url('index.php')) ?>">
      <span class="brand-emblem"><i class="fa-solid fa-gift"></i></span>
      <span class="d-flex flex-column lh-1">
        <span class="brand-name">Giftora</span>
        <span class="brand-sub">Luxury Gifting</span>
      </span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#giftoraNav" aria-controls="giftoraNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="giftoraNav">
      <!-- Search Form -->
      <form class="giftora-search mx-lg-4 my-3 my-lg-0 flex-grow-1" action="<?= e(url('shop.php')) ?>" method="get">
        <div class="input-group">
          <span class="input-group-text bg-transparent border-0 ps-3 text-muted">
            <i class="fa-solid fa-magnifying-glass"></i>
          </span>
          <input type="search" name="q" class="form-control border-0 bg-transparent shadow-none"
                 placeholder="Search candles, bouquets, hampers, personalized gifts..."
                 value="<?= e($_GET['q'] ?? '') ?>">
          <button class="btn btn-plum-sm rounded-pill me-1 my-1 px-3" type="submit">Search</button>
        </div>
      </form>

      <ul class="navbar-nav align-items-lg-center gap-lg-1">
        <li class="nav-item">
          <a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Home</a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle <?= $activePage === 'shop' ? 'active' : '' ?>" href="<?= e(url('shop.php')) ?>" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            Categories
          </a>
          <ul class="dropdown-menu dropdown-menu-end giftora-dropdown shadow-lg border-0 p-2">
            <li><a class="dropdown-item rounded-3 fw-semibold" href="<?= e(url('shop.php')) ?>"><i class="fa-solid fa-grid-2 me-2 text-lavender-dark"></i>All Gifts</a></li>
            <li><hr class="dropdown-divider"></li>
            <?php foreach ($navCategories as $cat): ?>
              <li>
                <a class="dropdown-item rounded-3" href="<?= e(url('shop.php?category=' . urlencode($cat['slug']))) ?>">
                  <i class="fa-solid <?= e($cat['icon']) ?> me-2 text-lavender-dark"></i><?= e($cat['name']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $activePage === 'occasions' ? 'active' : '' ?>" href="<?= e(url('shop.php?sort=popular')) ?>">Bestsellers</a>
        </li>
      </ul>

      <div class="d-flex align-items-center gap-2 ms-lg-3 mt-3 mt-lg-0">
        <a href="<?= e(url('wishlist.php')) ?>" class="nav-icon-btn position-relative" title="Wishlist">
          <i class="fa-regular fa-heart"></i>
          <span class="nav-badge" id="navWishlistCount" style="<?= $wishlistCount > 0 ? '' : 'display:none;' ?>"><?= $wishlistCount ?></span>
        </a>

        <a href="<?= e(url('cart.php')) ?>" class="nav-icon-btn position-relative" title="Shopping Bag">
          <i class="fa-solid fa-bag-shopping"></i>
          <span class="nav-badge" id="navCartCount" style="<?= $cartCount > 0 ? '' : 'display:none;' ?>"><?= $cartCount ?></span>
        </a>

        <?php if ($customer): ?>
          <div class="dropdown">
            <button class="btn btn-outline-plum rounded-pill dropdown-toggle px-3 py-2 btn-sm" type="button" data-bs-toggle="dropdown">
              <i class="fa-regular fa-user me-1"></i> <?= e(explode(' ', $customer['full_name'])[0]) ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end giftora-dropdown shadow-lg border-0 p-2">
              <li><a class="dropdown-item rounded-3" href="<?= e(url('customer/profile.php')) ?>"><i class="fa-regular fa-id-card me-2"></i>My Profile</a></li>
              <li><a class="dropdown-item rounded-3" href="<?= e(url('customer/orders.php')) ?>"><i class="fa-solid fa-box-open me-2"></i>My Orders</a></li>
              <li><a class="dropdown-item rounded-3" href="<?= e(url('customer/addresses.php')) ?>"><i class="fa-solid fa-location-dot me-2"></i>Saved Addresses</a></li>
              <li><a class="dropdown-item rounded-3" href="<?= e(url('wishlist.php')) ?>"><i class="fa-regular fa-heart me-2"></i>Wishlist</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item rounded-3 text-danger" href="<?= e(url('customer/logout.php')) ?>"><i class="fa-solid fa-right-from-bracket me-2"></i>Sign Out</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a href="<?= e(url('customer/login.php')) ?>" class="btn btn-plum rounded-pill px-3 py-2 btn-sm">Sign In</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<?php if ($flash): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  </div>
<?php endif; ?>
