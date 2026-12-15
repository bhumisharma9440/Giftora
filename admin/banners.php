<?php
$adminPage = 'banners';
$adminTitle = 'Banners & Featured – Giftora Admin';
$adminHeading = 'Homepage Banners & Featured Products';
require_once __DIR__ . '/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_banner') {
        $title = trim((string)($_POST['title'] ?? ''));
        $sub   = trim((string)($_POST['subtitle'] ?? ''));
        $badge = trim((string)($_POST['badge_text'] ?? ''));
        $cta   = trim((string)($_POST['cta_text'] ?? 'Explore Collection'));
        $link  = trim((string)($_POST['cta_link'] ?? 'shop.php'));
        $grad  = trim((string)($_POST['theme_gradient'] ?? 'linear-gradient(135deg, #2D2235 0%, #5B3E69 55%, #A66E83 100%)'));
        if ($title !== '') {
            $pdo->prepare('INSERT INTO banners (title, subtitle, badge_text, cta_text, cta_link, theme_gradient) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$title, $sub, $badge, $cta, $link, $grad]);
            setFlash('success', 'Homepage banner added.');
        }
    } elseif ($action === 'toggle_banner') {
        $bid = (int)($_POST['banner_id'] ?? 0);
        $pdo->prepare('UPDATE banners SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$bid]);
        setFlash('info', 'Banner visibility updated.');
    } elseif ($action === 'delete_banner') {
        $bid = (int)($_POST['banner_id'] ?? 0);
        $pdo->prepare('DELETE FROM banners WHERE id = ?')->execute([$bid]);
        setFlash('success', 'Banner deleted.');
    } elseif ($action === 'toggle_featured') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $pdo->prepare('UPDATE products SET is_featured = IF(is_featured = 1, 0, 1) WHERE id = ?')->execute([$pid]);
        setFlash('success', 'Featured product status updated.');
    }
    redirect('admin/banners.php');
}

$banners  = $pdo->query('SELECT * FROM banners ORDER BY sort_order ASC, id DESC')->fetchAll();
$products = $pdo->query('SELECT id, name, sku, is_featured, is_bestseller FROM products WHERE is_active = 1 ORDER BY is_featured DESC, name ASC')->fetchAll();
?>

<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="admin-card p-4">
      <h6 class="fw-bold mb-3">Active Homepage Banners</h6>
      <div class="d-grid gap-3">
        <?php foreach ($banners as $b): ?>
          <div class="p-3 rounded-4 text-white d-flex justify-content-between align-items-center gap-3" style="background: <?= e($b['theme_gradient']) ?>;">
            <div>
              <span class="badge bg-light text-dark mb-1"><?= e($b['badge_text'] ?: 'Banner') ?></span>
              <div class="fw-bold"><?= e($b['title']) ?></div>
              <div class="small opacity-75"><?= e($b['subtitle']) ?></div>
            </div>
            <div class="d-flex flex-column gap-1 flex-shrink-0">
              <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="toggle_banner">
                <input type="hidden" name="banner_id" value="<?= (int)$b['id'] ?>">
                <button type="submit" class="btn btn-sm btn-light rounded-pill px-3">
                  <?= $b['is_active'] ? 'Active' : 'Hidden' ?>
                </button>
              </form>
              <form method="post" onsubmit="return confirm('Delete this banner?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_banner">
                <input type="hidden" name="banner_id" value="<?= (int)$b['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-light rounded-pill px-3">Delete</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="admin-card p-4">
      <h6 class="fw-bold mb-3">Add Homepage Banner</h6>
      <form method="post" class="d-grid gap-2">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add_banner">
        <input type="text" name="badge_text" class="form-control form-control-sm" placeholder="Badge (e.g. Festive Sale)">
        <input type="text" name="title" class="form-control form-control-sm" required placeholder="Headline *">
        <textarea name="subtitle" rows="2" class="form-control form-control-sm" placeholder="Subtitle description"></textarea>
        <input type="text" name="cta_text" class="form-control form-control-sm" value="Shop Now">
        <input type="text" name="cta_link" class="form-control form-control-sm" value="shop.php">
        <select name="theme_gradient" class="form-select form-select-sm">
          <option value="linear-gradient(135deg, #2D2235 0%, #5B3E69 55%, #A66E83 100%)">Royal Plum &amp; Lavender</option>
          <option value="linear-gradient(135deg, #3C2834 0%, #7C4D62 60%, #C79A7B 100%)">Rosewood &amp; Champagne</option>
          <option value="linear-gradient(135deg, #23332F 0%, #3F6155 60%, #9E8A63 100%)">Botanical Sage &amp; Gold</option>
        </select>
        <button type="submit" class="btn btn-dark btn-sm rounded-pill mt-2">Add Banner</button>
      </form>
    </div>
  </div>
</div>

<div class="admin-card p-4">
  <h6 class="fw-bold mb-3">Quick Toggle Featured Homepage Products</h6>
  <div class="row g-2 small">
    <?php foreach ($products as $p): ?>
      <div class="col-md-6 col-xl-4">
        <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 border bg-light">
          <span class="text-truncate pe-2 fw-medium"><?= e($p['name']) ?></span>
          <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="toggle_featured">
            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
            <button type="submit" class="btn btn-sm rounded-pill py-0 px-3 <?= $p['is_featured'] ? 'btn-dark' : 'btn-outline-secondary' ?>">
              <?= $p['is_featured'] ? 'Featured' : 'Standard' ?>
            </button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
