<?php
require_once __DIR__ . '/../includes/auth.php';
if (isCustomerLoggedIn()) {
    redirect('customer/profile.php');
}

$pdo = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
            $oldSid = session_id();
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            mergeGuestCartToUser($pdo, (int)$user['id'], $oldSid);

            $dest = $_SESSION['redirect_after_login'] ?? '';
            unset($_SESSION['redirect_after_login']);
            setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
            if ($dest !== '' && str_starts_with($dest, '/')) {
                header('Location: ' . $dest);
                exit;
            }
            redirect('index.php');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Sign In – Giftora';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5">
  <div class="soft-panel p-4 p-md-5 mx-auto" style="max-width: 460px;">
    <div class="text-center mb-4">
      <span class="brand-emblem mb-2"><i class="fa-solid fa-gift"></i></span>
      <h2 class="font-serif text-plum mb-1">Welcome Back</h2>
      <p class="small text-muted mb-0">Sign in to access your wishlist, saved addresses &amp; orders</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger small rounded-3 py-2"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Email Address</label>
        <input type="email" name="email" class="form-control rounded-3" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com">
      </div>
      <div class="mb-3">
        <div class="d-flex justify-content-between">
          <label class="form-label small fw-semibold">Password</label>
          <a href="<?= e(url('customer/forgot-password.php')) ?>" class="small text-lavender-dark text-decoration-none">Forgot password?</a>
        </div>
        <input type="password" name="password" class="form-control rounded-3" required placeholder="Enter your password">
      </div>
      <button type="submit" class="btn btn-plum w-100 rounded-pill py-2 mt-2">Sign In</button>
    </form>

    <div class="p-3 rounded-4 bg-lavender-tint small mt-4">
      <div class="fw-semibold text-plum mb-1"><i class="fa-solid fa-circle-info me-1 text-lavender-dark"></i>Demo Customer Account</div>
      <div class="text-muted">Email: <code>priya@example.com</code> · Password: <code>password</code></div>
    </div>

    <div class="text-center small text-muted mt-4">
      New to Giftora? <a href="<?= e(url('customer/register.php')) ?>" class="text-lavender-dark fw-semibold text-decoration-none">Create an account</a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
