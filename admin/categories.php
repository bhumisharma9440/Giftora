<?php
$adminPage = 'categories';
$adminTitle = 'Categories – Giftora Admin';
$adminHeading = 'Product Categories';
require_once __DIR__ . '/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid security token.');
        redirect('admin/categories.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $icon = trim((string)($_POST['icon'] ?? 'fa-gift'));
        if ($name !== '') {
            $slug = slugify($name);
            try {
                $pdo->prepare('INSERT INTO categories (name, slug, description, icon) VALUES (?, ?, ?, ?)')
                    ->execute([$name, $slug, $desc, $icon ?: 'fa-gift']);
                setFlash('success', 'Category "' . $name . '" created.');
            } catch (PDOException $e) {
                setFlash('danger', 'Category already exists.');
            }
        }
        redirect('admin/categories.php');
    }

    if ($action === 'delete') {
        $catId = (int)($_POST['category_id'] ?? 0);
        try {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$catId]);
            setFlash('success', 'Category deleted.');
        } catch (PDOException $e) {
            setFlash('danger', 'Cannot delete a category that still has products assigned.');
        }
        redirect('admin/categories.php');
    }
}

$categories = $pdo->query('
  SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id) AS product_count
  FROM categories c
  ORDER BY c.id ASC
')->fetchAll();
?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="admin-card overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table small">
          <thead>
            <tr>
              <th class="ps-4">Category</th>
              <th>Slug</th>
              <th>Products</th>
              <th class="text-end pe-4">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td class="ps-4 fw-bold"><i class="fa-solid <?= e($c['icon']) ?> me-2 text-muted"></i><?= e($c['name']) ?></td>
                <td><code><?= e($c['slug']) ?></code></td>
                <td><span class="badge bg-light text-dark border"><?= (int)$c['product_count'] ?></span></td>
                <td class="text-end pe-4">
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this category?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="admin-card p-4">
      <h6 class="fw-bold mb-3">Add New Category</h6>
      <form method="post" class="d-grid gap-3">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add">
        <div>
          <label class="form-label small fw-semibold">Category Name *</label>
          <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. Luxury Hampers">
        </div>
        <div>
          <label class="form-label small fw-semibold">Font Awesome Icon Class</label>
          <input type="text" name="icon" class="form-control form-control-sm" value="fa-gift" placeholder="fa-gift">
        </div>
        <div>
          <label class="form-label small fw-semibold">Description</label>
          <textarea name="description" rows="2" class="form-control form-control-sm"></textarea>
        </div>
        <button type="submit" class="btn btn-dark btn-sm rounded-pill">Create Category</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
