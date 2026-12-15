<?php
$adminPage = 'products';
require_once __DIR__ . '/includes/admin_header.php';

$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$product = [
    'category_id' => '', 'name' => '', 'sku' => 'GFT-' . random_int(2000, 9999),
    'short_description' => '', 'description' => '', 'price' => '', 'discount_price' => '',
    'stock_quantity' => 20, 'low_stock_threshold' => 5, 'occasion_tag' => 'Birthday',
    'is_featured' => 0, 'is_trending' => 0, 'is_new_arrival' => 1, 'is_bestseller' => 0, 'is_active' => 1,
];

if ($editing) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        setFlash('warning', 'Product not found.');
        redirect('admin/products.php');
    }
    $product = $found;
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

// Handle Delete Image
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_image' && $editing) {
    if (verifyCsrf()) {
        $imgId = (int)($_POST['image_id'] ?? 0);
        $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$imgId, $id]);
        setFlash('info', 'Product image removed.');
    }
    redirect('admin/product-form.php?id=' . $id);
}

// Handle Save Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_product') {
    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid security token.');
        redirect('admin/products.php');
    }

    $catId     = (int)($_POST['category_id'] ?? 0);
    $name      = trim((string)($_POST['name'] ?? ''));
    $sku       = strtoupper(trim((string)($_POST['sku'] ?? '')));
    $shortDesc = trim((string)($_POST['short_description'] ?? ''));
    $desc      = trim((string)($_POST['description'] ?? ''));
    $price     = (float)($_POST['price'] ?? 0);
    $discPrice = $_POST['discount_price'] !== '' ? (float)$_POST['discount_price'] : null;
    $stock     = max(0, (int)($_POST['stock_quantity'] ?? 0));
    $lowThresh = max(1, (int)($_POST['low_stock_threshold'] ?? 5));
    $occasion  = trim((string)($_POST['occasion_tag'] ?? 'All Occasions'));
    $featured  = !empty($_POST['is_featured']) ? 1 : 0;
    $trending  = !empty($_POST['is_trending']) ? 1 : 0;
    $newArr    = !empty($_POST['is_new_arrival']) ? 1 : 0;
    $best      = !empty($_POST['is_bestseller']) ? 1 : 0;
    $active    = !empty($_POST['is_active']) ? 1 : 0;

    if ($name === '' || $catId <= 0 || $price <= 0 || $desc === '') {
        setFlash('danger', 'Please fill in all required fields (Name, Category, Price, Description).');
    } else {
        $slug = slugify($name) . ($editing ? '' : '-' . random_int(10, 99));
        try {
            if ($editing) {
                $upd = $pdo->prepare('
                  UPDATE products SET category_id=?, name=?, sku=?, short_description=?, description=?, price=?, discount_price=?,
                         stock_quantity=?, low_stock_threshold=?, occasion_tag=?, is_featured=?, is_trending=?, is_new_arrival=?, is_bestseller=?, is_active=?
                  WHERE id=?
                ');
                $upd->execute([$catId, $name, $sku, $shortDesc, $desc, $price, $discPrice, $stock, $lowThresh, $occasion, $featured, $trending, $newArr, $best, $active, $id]);
                $savedId = $id;
            } else {
                $ins = $pdo->prepare('
                  INSERT INTO products (category_id, name, slug, sku, short_description, description, price, discount_price, stock_quantity, low_stock_threshold, occasion_tag, is_featured, is_trending, is_new_arrival, is_bestseller, is_active)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $ins->execute([$catId, $name, $slug, $sku, $shortDesc, $desc, $price, $discPrice, $stock, $lowThresh, $occasion, $featured, $trending, $newArr, $best, $active]);
                $savedId = (int)$pdo->lastInsertId();
            }

            // Handle optional image upload
            if (!empty($_FILES['product_image']['name'])) {
                $up = handleProductImageUpload($_FILES['product_image']);
                if ($up['ok']) {
                    $hasPrimary = (int)$pdo->query("SELECT COUNT(*) FROM product_images WHERE product_id = $savedId AND is_primary = 1")->fetchColumn();
                    $pdo->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary) VALUES (?, ?, ?, ?)')
                        ->execute([$savedId, $up['path'], $name, $hasPrimary ? 0 : 1]);
                } else {
                    setFlash('warning', 'Product saved, but image upload failed: ' . $up['error']);
                    redirect('admin/product-form.php?id=' . $savedId);
                }
            }

            setFlash('success', $editing ? 'Product updated successfully.' : 'New gift product created!');
            redirect('admin/products.php');
        } catch (PDOException $e) {
            setFlash('danger', 'Database error: ' . $e->getMessage());
        }
    }
}

$existingImages = [];
if ($editing) {
    $imStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC');
    $imStmt->execute([$id]);
    $existingImages = $imStmt->fetchAll();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h5 class="fw-bold mb-0"><?= $editing ? 'Edit Gift Product' : 'Add New Gift Product' ?></h5>
  <a href="<?= e(url('admin/products.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">&larr; Back to Products</a>
</div>

<div class="admin-card p-4">
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="save_product">

    <div class="col-md-6">
      <label class="form-label small fw-semibold">Product Name *</label>
      <input type="text" name="name" class="form-control" required value="<?= e($product['name']) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Category *</label>
      <select name="category_id" class="form-select" required>
        <option value="">Select Category</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= (int)$product['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold">SKU *</label>
      <input type="text" name="sku" class="form-control" required value="<?= e($product['sku']) ?>">
    </div>

    <div class="col-md-3">
      <label class="form-label small fw-semibold">Regular Price (₹) *</label>
      <input type="number" step="0.01" name="price" class="form-control" required value="<?= e((string)$product['price']) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Discount Price (₹)</label>
      <input type="number" step="0.01" name="discount_price" class="form-control" value="<?= e((string)($product['discount_price'] ?? '')) ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Stock Qty *</label>
      <input type="number" name="stock_quantity" class="form-control" required value="<?= (int)$product['stock_quantity'] ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Low Stock Alert</label>
      <input type="number" name="low_stock_threshold" class="form-control" value="<?= (int)$product['low_stock_threshold'] ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Occasion Tag</label>
      <select name="occasion_tag" class="form-select">
        <?php foreach (['Birthday', 'Anniversary', 'Wedding', 'Festival', 'Corporate', 'All Occasions'] as $occ): ?>
          <option value="<?= e($occ) ?>" <?= $product['occasion_tag'] === $occ ? 'selected' : '' ?>><?= e($occ) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-12">
      <label class="form-label small fw-semibold">Short Description</label>
      <input type="text" name="short_description" class="form-control" maxlength="280" value="<?= e($product['short_description'] ?? '') ?>">
    </div>
    <div class="col-12">
      <label class="form-label small fw-semibold">Full Description *</label>
      <textarea name="description" rows="4" class="form-control" required><?= e($product['description']) ?></textarea>
    </div>

    <div class="col-md-6">
      <label class="form-label small fw-semibold">Upload Product Image (JPG / PNG / WEBP, max 3MB)</label>
      <input type="file" name="product_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
    </div>

    <div class="col-md-6 d-flex flex-wrap align-items-end gap-3 pb-1">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="f1" <?= $product['is_featured'] ? 'checked' : '' ?>><label class="form-check-label small" for="f1">Featured</label></div>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_trending" value="1" id="f2" <?= $product['is_trending'] ? 'checked' : '' ?>><label class="form-check-label small" for="f2">Trending</label></div>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_new_arrival" value="1" id="f3" <?= $product['is_new_arrival'] ? 'checked' : '' ?>><label class="form-check-label small" for="f3">New Arrival</label></div>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_bestseller" value="1" id="f4" <?= $product['is_bestseller'] ? 'checked' : '' ?>><label class="form-check-label small" for="f4">Bestseller</label></div>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="f5" <?= $product['is_active'] ? 'checked' : '' ?>><label class="form-check-label small" for="f5">Active</label></div>
    </div>

    <div class="col-12 pt-2">
      <button type="submit" class="btn btn-dark rounded-pill px-4"><?= $editing ? 'Update Product' : 'Create Product' ?></button>
    </div>
  </form>

  <?php if (!empty($existingImages)): ?>
    <hr class="my-4">
    <h6 class="fw-bold mb-3">Current Product Images</h6>
    <div class="d-flex flex-wrap gap-3">
      <?php foreach ($existingImages as $im): ?>
        <div class="border rounded-3 p-2 text-center bg-light">
          <img src="<?= e(url($im['image_path'])) ?>" alt="" style="width:96px;height:96px;object-fit:cover;" class="rounded-2 d-block mb-2">
          <form method="post" onsubmit="return confirm('Remove this image?');">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="delete_image">
            <input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Remove</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
