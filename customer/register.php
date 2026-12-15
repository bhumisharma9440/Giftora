<?php
require_once __DIR__ . '/../includes/auth.php';
if (isCustomerLoggedIn()) {
    redirect('customer/profile.php');
}

$pdo = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid security token.';
    } else {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone    = trim((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['confirm_password'] ?? '');

        if (strlen($fullName) < 2) $errors[] = 'Please enter your full name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins  = $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)');
                $ins->execute([$fullName, $email, $phone !== '' ? $phone : null, $hash]);
                $newId = (int)$pdo->lastInsertId();

                $oldSid = session_id();
                session_regenerate_id(true);
                $_SESSION['user_id']   = $newId;
                $_SESSION['user_name'] = $fullName;
                mergeGuestCartToUser($pdo, $newId, $oldSid);

                setFlash('success', 'Welcome to Giftora, ' . $fullName . '! Your account is ready.');
                redirect('index.php');
            }
        }
    }
}

$pageTitle = 'Create Account – Giftora';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5">
  <div class="soft-panel p-4 p-md-5 mx-auto" style="max-width: 500px;">
    <div class="text-center mb-4">
      <span class="brand-emblem mb-2"><i class="fa-solid fa-sparkles"></i></span>
      <h2 class="font-serif text-plum mb-1">Join Giftora</h2>
      <p class="small text-muted mb-0">Create your personal gifting account in seconds</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger small rounded-3 py-2">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post">
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Full Name</label>
        <input type="text" name="full_name" class="form-control rounded-3" required value="<?= e($_POST['full_name'] ?? '') ?>" placeholder="Aarav Sharma">
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Email Address</label>
        <input type="email" name="email" class="form-control rounded-3" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="aarav@example.com">
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Phone Number</label>
        <input type="text" name="phone" class="form-control rounded-3" value="<?= e($_POST['phone'] ?? '') ?>" placeholder="+91 98765 43210">
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Password</label>
          <input type="password" name="password" class="form-control rounded-3" required minlength="6" placeholder="Min. 6 chars">
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Confirm Password</label>
          <input type="password" name="confirm_password" class="form-control rounded-3" required minlength="6" placeholder="Repeat password">
        </div>
      </div>
      <button type="submit" class="btn btn-plum w-100 rounded-pill py-2 mt-2">Create Account</button>
    </form>

    <div class="text-center small text-muted mt-4">
      Already have an account? <a href="<?= e(url('customer/login.php')) ?>" class="text-lavender-dark fw-semibold text-decoration-none">Sign In</a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
