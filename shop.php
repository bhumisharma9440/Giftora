<?php
$pageTitle = 'Shop Curated Gifts – Giftora';
$activePage = 'shop';
require_once __DIR__ . '/includes/header.php';

$wishlistIds = getUserWishlistIds($pdo);

// Filters & Pagination
$search      = trim((string)($_GET['q'] ?? ''));
$catSlug     = trim((string)($_GET['category'] ?? ''));
$occasion    = trim((string)($_GET['occasion'] ?? ''));
$minPrice    = $_GET['min_price'] !== null && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : null;
$maxPrice    = $_GET['max_price'] !== null && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;
$sort        = trim((string)($_GET['sort'] ?? 'featured'));
$page        = max(1, (int)($_GET['page'] ?? 1));
$perPage     = 9;
$offset      = ($page - 1) * $perPage;

$where  = ['p.is_active = 1'];
$params = [];

if ($search !== '') {
    $where[]  = '(p.name LIKE ? OR p.short_description LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    $like     = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($catSlug !== '') {
    $where[]  = 'c.slug = ?';
    $params[] = $catSlug;
}
if ($occasion !== '') {
    $where[]  = 'p.occasion_tag = ?';
    $params[] = $occasion;
}
if ($minPrice !== null) {
    $where[]  = 'COALESCE(NULLIF(p.discount_price, 0), p.price) >= ?';
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[]  = 'COALESCE(NULLIF(p.discount_price, 0), p.price) <= ?';
    $params[] = $maxPrice;
}

$whereSql = implode(' AND ', $where);

$orderSql = match ($sort) {
    'price_asc'  => 'COALESCE(NULLIF(p.discount_price, 0), p.price) ASC',
    'price_desc' => 'COALESCE(NULLIF(p.discount_price, 0), p.price) DESC',
    'popular'    => 'p.is_bestseller DESC, p.views_count DESC',
    'newest'     => 'p.created_at DESC',
    default      => 'p.is_featured DESC, p.id DESC',
};

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE $whereSql");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalItems / $perPage));

$sql = "
  SELECT p.*, c.name AS category_name,
         (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS image_path,
         (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND is_approved = 1) AS avg_rating
  FROM products p
  INNER JOIN categories c ON c.id = p.category_id
  WHERE $whereSql
  ORDER BY $orderSql
  LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$occasionsList = ['Birthday', 'Anniversary', 'Wedding', 'Festival', 'Corporate'];
?>

<main class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
    <div>
      <div class="section-eyebrow">Giftora Boutique</div>
      <h1 class="section-title mb-1">
        <?= $catSlug ? e(ucwords(str_replace('-', ' ', $catSlug))) : ($search ? 'Search: "' . e($search) . '"' : 'All Curated Gifts') ?>
      </h1>
      <p class="text-muted small mb-0">Showing <?= count($products) ?> of <?= $totalItems ?> handcrafted gift items</p>
    </div>

    <form method="get" class="d-flex align-items-center gap-2">
      <input type="hidden" name="q" value="<?= e($search) ?>">
      <input type="hidden" name="category" value="<?= e($catSlug) ?>">
      <input type="hidden" name="occasion" value="<?= e($occasion) ?>">
      <input type="hidden" name="min_price" value="<?= e($minPrice !== null ? (string)$minPrice : '') ?>">
      <input type="hidden" name="max_price" value="<?= e($maxPrice !== null ? (string)$maxPrice : '') ?>">
      <label class="small text-muted text-nowrap" for="sortSelect">Sort by:</label>
      <select id="sortSelect" name="sort" class="form-select form-select-sm rounded-pill border-lavender" onchange="this.form.submit()">
        <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Featured</option>
        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Popularity</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
      </select>
    </form>
  </div>

  <div class="row g-4">
    <!-- Sidebar Filters -->
    <aside class="col-lg-3">
      <div class="soft-panel p-4 sticky-lg-top" style="top: 96px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="fw-bold mb-0 text-plum"><i class="fa-solid fa-sliders me-2 text-lavender-dark"></i>Filter Gifts</h6>
          <a href="<?= e(url('shop.php')) ?>" class="small text-lavender-dark text-decoration-none fw-semibold">Reset</a>
        </div>

        <form method="get" action="<?= e(url('shop.php')) ?>">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Keyword</label>
            <input type="text" name="q" class="form-control form-control-sm rounded-3" value="<?= e($search) ?>" placeholder="Search gifts...">
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Category</label>
            <select name="category" class="form-select form-select-sm rounded-3">
              <option value="">All Categories</option>
              <?php foreach ($navCategories as $c): ?>
                <option value="<?= e($c['slug']) ?>" <?= $catSlug === $c['slug'] ? 'selected' : '' ?>>
                  <?= e($c['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Occasion</label>
            <select name="occasion" class="form-select form-select-sm rounded-3">
              <option value="">All Occasions</option>
              <?php foreach ($occasionsList as $occ): ?>
                <option value="<?= e($occ) ?>" <?= $occasion === $occ ? 'selected' : '' ?>><?= e($occ) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Price Range (₹)</label>
            <div class="row g-2">
              <div class="col-6">
                <input type="number" name="min_price" class="form-control form-control-sm rounded-3" placeholder="Min" value="<?= e($minPrice !== null ? (string)$minPrice : '') ?>">
              </div>
              <div class="col-6">
                <input type="number" name="max_price" class="form-control form-control-sm rounded-3" placeholder="Max" value="<?= e($maxPrice !== null ? (string)$maxPrice : '') ?>">
              </div>
            </div>
          </div>

          <input type="hidden" name="sort" value="<?= e($sort) ?>">
          <button type="submit" class="btn btn-plum btn-sm w-100 rounded-pill">Apply Filters</button>
        </form>
      </div>
    </aside>

    <!-- Product Grid -->
    <div class="col-lg-9">
      <?php if (empty($products)): ?>
        <div class="soft-panel p-5 text-center">
          <div class="fs-1 text-lavender-dark mb-3"><i class="fa-solid fa-gift"></i></div>
          <h4 class="font-serif text-plum">No matching gifts found</h4>
          <p class="text-muted small mb-4">Try adjusting your price range, occasion, or search keywords.</p>
          <a href="<?= e(url('shop.php')) ?>" class="btn btn-plum rounded-pill px-4">View All Gifts</a>
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($products as $product): ?>
            <div class="col-sm-6 col-xl-4">
              <?php include __DIR__ . '/includes/product_card.php'; ?>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
          <nav class="mt-5" aria-label="Catalog pagination">
            <ul class="pagination justify-content-center gap-2">
              <?php
              $queryBase = $_GET;
              for ($p = 1; $p <= $totalPages; $p++):
                  $queryBase['page'] = $p;
                  $link = url('shop.php?' . http_build_query($queryBase));
              ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                  <a class="page-link rounded-pill border-lavender <?= $p === $page ? 'bg-dark border-dark text-white' : 'text-plum' ?>" href="<?= e($link) ?>"><?= $p ?></a>
                </li>
              <?php endfor; ?>
            </ul>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
