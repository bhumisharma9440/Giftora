<?php
require_once __DIR__ . '/../includes/auth.php';
if (isAdminLoggedIn()) {
    redirect('admin/index.php');
}

$pdo = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Invalid security token.';
    } else {
        $identifier = trim((string)($_POST['identifier'] ?? ''));
        $password   = (string)($_POST['password'] ?? '');

        $stmt = $pdo->prepare('SELECT * FROM admin WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            $oldSid = session_id();
            session_regenerate_id(true);
            $newSid = session_id();
            // Keep any guest cart linked to this browser session intact
            $pdo->prepare('UPDATE cart SET session_id = ? WHERE session_id = ? AND user_id IS NULL')
                ->execute([$newSid, $oldSid]);
            $_SESSION['admin_id']   = (int)$admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_role'] = $admin['role'];
            $pdo->prepare('UPDATE admin SET last_login = NOW() WHERE id = ?')->execute([$admin['id']]);
            setFlash('success', 'Welcome to Giftora Admin, ' . $admin['full_name'] . '.');
            redirect('admin/index.php');
        } else {
            $error = 'Invalid admin credentials.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Sign In – Giftora</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3" style="background: linear-gradient(135deg, #261C2E 0%, #4A355C 100%);">
  <div class="soft-panel p-4 p-md-5 w-100" style="max-width: 440px;">
    <div class="text-center mb-4">
      <span class="brand-emblem mb-2"><i class="fa-solid fa-shield-halved"></i></span>
      <h2 class="font-serif text-plum mb-1">Giftora Admin</h2>
      <p class="small text-muted mb-0">Authorized Store Management Portal</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger small rounded-3 py-2"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Username or Email</label>
        <input type="text" name="identifier" class="form-control rounded-3" required placeholder="admin@giftora.com" value="<?= e($_POST['identifier'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Password</label>
        <input type="password" name="password" class="form-control rounded-3" required placeholder="Enter password">
      </div>
      <button type="submit" class="btn btn-plum w-100 rounded-pill py-2 mt-2">Sign In to Dashboard</button>
    </form>

    <div class="p-3 rounded-4 bg-lavender-tint small mt-4">
      <div class="fw-semibold text-plum mb-1">Demo Admin Credentials</div>
      <div class="text-muted">Email: <code>admin@giftora.com</code> (or <code>admin</code>)<br>Password: <code>password</code></div>
    </div>

    <div class="text-center mt-3 small">
      <a href="<?= e(url('index.php')) ?>" class="text-lavender-dark text-decoration-none fw-semibold"><i class="fa-solid fa-arrow-left me-1"></i>Back to Storefront</a>
    </div>
  </div>
</body>
</html>
