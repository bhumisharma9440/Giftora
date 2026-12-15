<?php
$adminPage = 'reviews';
$adminTitle = 'Customer Reviews – Giftora Admin';
$adminHeading = 'Customer Reviews Moderation';
require_once __DIR__ . '/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $rid = (int)($_POST['review_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'toggle' && $rid > 0) {
        $pdo->prepare('UPDATE reviews SET is_approved = IF(is_approved = 1, 0, 1) WHERE id = ?')->execute([$rid]);
        setFlash('info', 'Review visibility updated.');
    } elseif ($action === 'delete' && $rid > 0) {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$rid]);
        setFlash('success', 'Review deleted.');
    }
    redirect('admin/reviews.php');
}

$reviews = $pdo->query('
  SELECT r.*, u.full_name, p.name AS product_name
  FROM reviews r
  INNER JOIN users u ON u.id = r.user_id
  INNER JOIN products p ON p.id = r.product_id
  ORDER BY r.created_at DESC
')->fetchAll();
?>

<div class="admin-card overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 admin-table small">
      <thead>
        <tr>
          <th class="ps-4">Product</th>
          <th>Customer</th>
          <th>Rating</th>
          <th>Review</th>
          <th>Status</th>
          <th class="text-end pe-4">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($reviews as $r): ?>
          <tr>
            <td class="ps-4 fw-semibold"><?= e($r['product_name']) ?></td>
            <td><?= e($r['full_name']) ?></td>
            <td class="text-warning text-nowrap">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <i class="fa-<?= $i <= (int)$r['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
              <?php endfor; ?>
            </td>
            <td style="max-width:340px;">
              <div class="fw-semibold"><?= e($r['title']) ?></div>
              <div class="text-muted"><?= e($r['comment']) ?></div>
            </td>
            <td>
              <span class="badge rounded-pill <?= $r['is_approved'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>">
                <?= $r['is_approved'] ? 'Approved' : 'Hidden' ?>
              </span>
            </td>
            <td class="text-end pe-4 text-nowrap">
              <form method="post" class="d-inline">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2">
                  <?= $r['is_approved'] ? 'Hide' : 'Approve' ?>
                </button>
              </form>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this review?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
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
