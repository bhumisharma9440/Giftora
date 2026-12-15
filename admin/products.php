<?php
$adminPage = 'products';
$adminTitle = 'Products & Inventory – Giftora Admin';
$adminHeading = 'Products & Stock Management';
require_once __DIR__ . '/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid security token.');
        redirect('admin/products.php');
    }
    $action = $_POST['action'] ?? '';
    $prodId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'delete' && $prodId > 0) {
        try {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$prodId]);
            setFlash('success', 'Product deleted.');
        } catch (PDOException $e) {
            // If linked to existing orders, deactivate instead
            $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$prodId]);
            setFlash('info', 'Product is referenced in past orders, so it was archived (deactivated) instead.');
        }
        redirect('admin/products.php');
    }

    if ($action === 'quick_stock' && $prodId > 0) {
        $stock = max(0, (int)($_POST['stock_quantity'] ?? 0));
        $pdo->prepare('UPDATE products SET stock_quantity = ? WHERE id = ?')->execute([$stock, $prodId]);
        setFlash('success', 'Stock quantity updated.');
        redirect('admin/products.php');
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$filter = trim((string)($_GET['filter'] ?? ''));
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR c.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($filter === 'low_stock') {
    $where[] = 'p.stock_quantity <= p.low_stock_threshold';
}

$stmt = $pdo->prepare('
  SELECT p.*, c.name AS category_name,
         (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS image_path
  FROM products p
  INNER JOIN categories c ON c.id = p.category_id
  WHERE ' . implode(' AND ', $where) . '
  ORDER BY p.id DESC
');
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <form method="get" class="d-flex gap-2">
    <input type="text" name="q" class="form-control form-control-sm rounded-pill px-3" placeholder="Search name, SKU, category..." value="<?= e($q) ?>">
    <select name="filter" class="form-select form-select-sm rounded-pill" onchange="this.form.submit()">
      <option value="">All Products</option>
      <option value="low_stock" <?= $filter === 'low_stock' ? 'selected' : '' ?>>Low Stock Only</option>
    </select>
    <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3">Filter</button>
  </form>
  <a href="<?= e(url('admin/product-form.php')) ?>" class="btn btn-dark btn-sm rounded-pill px-4">
    <i class="fa-solid fa-plus me-1"></i>Add New Gift
  </a>
</div>

<div class="admin-card overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 admin-table small">
      <thead>
        <tr>
          <th class="ps-4">Product</th>
          <th>Category</th>
          <th>Price</th>
          <th>Stock</th>
          <th>Flags</th>
          <th>Status</th>
          <th class="text-end pe-4">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td class="ps-4">
              <div class="d-flex align-items-center gap-3">
                <img src="<?= e(url($p['image_path'] ?: 'assets/images/products/candles.svg')) ?>" alt="" class="rounded-3 border" style="width:48px;height:48px;object-fit:cover;">
                <div>
                  <div class="fw-bold"><?= e($p['name']) ?></div>
                  <div class="text-muted">SKU: <?= e($p['sku']) ?></div>
                </div>
              </div>
            </td>
            <td><?= e($p['category_name']) ?></td>
            <td>
              <div class="fw-bold"><?= formatPrice(effectivePrice($p)) ?></div>
              <?php if (!empty($p['discount_price']) && $p['discount_price'] < $p['price']): ?>
                <div class="text-muted text-decoration-line-through"><?= formatPrice((float)$p['price']) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <form method="post" class="d-flex align-items-center gap-1">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="quick_stock">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <input type="number" name="stock_quantity" value="<?= (int)$p['stock_quantity'] ?>" min="0" class="form-control form-control-sm text-center" style="width:68px;">
                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Save Stock"><i class="fa-solid fa-check"></i></button>
              </form>
              <?php if ((int)$p['stock_quantity'] <= (int)$p['low_stock_threshold']): ?>
                <span class="badge bg-danger-subtle text-danger mt-1">Low Stock</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($p['is_featured']): ?><span class="badge bg-primary-subtle text-primary">Featured</span><?php endif; ?>
              <?php if ($p['is_bestseller']): ?><span class="badge bg-warning-subtle text-warning-emphasis">Bestseller</span><?php endif; ?>
              <?php if ($p['is_new_arrival']): ?><span class="badge bg-info-subtle text-info-emphasis">New</span><?php endif; ?>
            </td>
            <td>
              <span class="badge rounded-pill <?= $p['is_active'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                <?= $p['is_active'] ? 'Active' : 'Archived' ?>
              </span>
            </td>
            <td class="text-end pe-4">
              <a href="<?= e(url('admin/product-form.php?id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">Edit</a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this product?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
