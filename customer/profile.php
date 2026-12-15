<?php
require_once __DIR__ . '/../includes/auth.php';
requireCustomerLogin();

$pdo = getDB();
$user = currentCustomer($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('danger', 'Invalid security token.');
        redirect('customer/profile.php');
    }

    $action = $_POST['form_action'] ?? '';
    if ($action === 'update_profile') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone    = trim((string)($_POST['phone'] ?? ''));
        if (strlen($fullName) < 2) {
            setFlash('danger', 'Full name must be at least 2 characters.');
        } else {
            $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?')
                ->execute([$fullName, $phone !== '' ? $phone : null, $user['id']]);
            $_SESSION['user_name'] = $fullName;
            setFlash('success', 'Profile updated successfully.');
        }
        redirect('customer/profile.php');
    }

    if ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $row = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $row->execute([$user['id']]);
        $hash = $row->fetchColumn();

        if (!password_verify($current, (string)$hash)) {
            setFlash('danger', 'Current password is incorrect.');
        } elseif (strlen($newPass) < 6) {
            setFlash('danger', 'New password must be at least 6 characters.');
        } elseif ($newPass !== $confirm) {
            setFlash('danger', 'New passwords do not match.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $user['id']]);
            setFlash('success', 'Password changed successfully.');
        }
        redirect('customer/profile.php');
    }
}

$pageTitle = 'My Profile – Giftora';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5">
  <div class="row g-4">
    <aside class="col-lg-3">
      <div class="soft-panel p-3">
        <div class="p-3 text-center border-bottom border-lavender mb-2">
          <div class="brand-emblem mx-auto mb-2" style="width:54px;height:54px;font-size:1.3rem;">
            <?= e(strtoupper(substr($user['full_name'], 0, 1))) ?>
          </div>
          <div class="fw-bold text-plum"><?= e($user['full_name']) ?></div>
          <div class="small text-muted"><?= e($user['email']) ?></div>
        </div>
        <div class="list-group list-group-flush small">
          <a href="<?= e(url('customer/profile.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-3 active bg-dark text-white"><i class="fa-regular fa-id-card me-2"></i>My Profile</a>
          <a href="<?= e(url('customer/orders.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-3"><i class="fa-solid fa-box-open me-2"></i>Order History</a>
          <a href="<?= e(url('customer/addresses.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-3"><i class="fa-solid fa-location-dot me-2"></i>Saved Addresses</a>
          <a href="<?= e(url('wishlist.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-3"><i class="fa-regular fa-heart me-2"></i>My Wishlist</a>
          <a href="<?= e(url('customer/logout.php')) ?>" class="list-group-item list-group-item-action border-0 rounded-3 text-danger"><i class="fa-solid fa-right-from-bracket me-2"></i>Sign Out</a>
        </div>
      </div>
    </aside>

    <div class="col-lg-9">
      <div class="soft-panel p-4 mb-4">
        <h4 class="font-serif text-plum mb-3">Personal Details</h4>
        <form method="post" class="row g-3">
          <?= csrfField() ?>
          <input type="hidden" name="form_action" value="update_profile">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Full Name</label>
            <input type="text" name="full_name" class="form-control rounded-3" value="<?= e($user['full_name']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Email Address</label>
            <input type="email" class="form-control rounded-3 bg-light" value="<?= e($user['email']) ?>" disabled>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Phone Number</label>
            <input type="text" name="phone" class="form-control rounded-3" value="<?= e($user['phone'] ?? '') ?>" placeholder="+91 98765 43210">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-plum rounded-pill px-4">Save Changes</button>
          </div>
        </form>
      </div>

      <div class="soft-panel p-4">
        <h4 class="font-serif text-plum mb-3">Change Password</h4>
        <form method="post" class="row g-3">
          <?= csrfField() ?>
          <input type="hidden" name="form_action" value="change_password">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Current Password</label>
            <input type="password" name="current_password" class="form-control rounded-3" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">New Password</label>
            <input type="password" name="new_password" class="form-control rounded-3" required minlength="6">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control rounded-3" required minlength="6">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-outline-plum rounded-pill px-4">Update Password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
