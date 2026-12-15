<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo = getDB();

$step = 'request';
$resetToken = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$demoResetLink = '';
$message = '';
$error = '';

if ($resetToken !== '') {
    $step = 'reset';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Invalid security token.';
    } elseif (($_POST['mode'] ?? '') === 'request') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if ($u) {
            $token = bin2hex(random_bytes(20));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $pdo->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?')
                ->execute([$token, $expires, $u['id']]);
            $demoResetLink = url('customer/forgot-password.php?token=' . urlencode($token));
            $message = 'Password reset link generated! Since this is a local XAMPP setup without SMTP, click the secure link below to set a new password.';
        } else {
            $message = 'If an account matches that email, a password reset link has been generated.';
        }
    } elseif (($_POST['mode'] ?? '') === 'reset') {
        $newPass = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (strlen($newPass) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($newPass !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE reset_token = ? AND reset_expires >= NOW() LIMIT 1');
            $stmt->execute([$resetToken]);
            $u = $stmt->fetch();
            if (!$u) {
                $error = 'This reset link is invalid or has expired.';
            } else {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?')
                    ->execute([$hash, $u['id']]);
                setFlash('success', 'Your password has been updated. You may now sign in.');
                redirect('customer/login.php');
            }
        }
    }
}

$pageTitle = 'Reset Password – Giftora';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5">
  <div class="soft-panel p-4 p-md-5 mx-auto" style="max-width: 470px;">
    <div class="text-center mb-4">
      <span class="brand-emblem mb-2"><i class="fa-solid fa-key"></i></span>
      <h2 class="font-serif text-plum mb-1"><?= $step === 'reset' ? 'Set New Password' : 'Forgot Password' ?></h2>
      <p class="small text-muted mb-0">
        <?= $step === 'reset' ? 'Choose a strong new password for your Giftora account' : 'Enter your registered email to generate a secure reset link' ?>
      </p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger small rounded-3 py-2"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($message): ?>
      <div class="alert alert-success small rounded-3 py-2">
        <?= e($message) ?>
        <?php if ($demoResetLink): ?>
          <div class="mt-2">
            <a href="<?= e($demoResetLink) ?>" class="btn btn-plum btn-sm rounded-pill">Open Password Reset Link</a>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($step === 'reset'): ?>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="mode" value="reset">
        <input type="hidden" name="token" value="<?= e($resetToken) ?>">
        <div class="mb-3">
          <label class="form-label small fw-semibold">New Password</label>
          <input type="password" name="password" class="form-control rounded-3" required minlength="6">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control rounded-3" required minlength="6">
        </div>
        <button type="submit" class="btn btn-plum w-100 rounded-pill py-2">Update Password</button>
      </form>
    <?php else: ?>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="mode" value="request">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Registered Email Address</label>
          <input type="email" name="email" class="form-control rounded-3" required placeholder="priya@example.com">
        </div>
        <button type="submit" class="btn btn-plum w-100 rounded-pill py-2">Send Reset Link</button>
      </form>
    <?php endif; ?>

    <div class="text-center small mt-4">
      <a href="<?= e(url('customer/login.php')) ?>" class="text-lavender-dark fw-semibold text-decoration-none">Back to Sign In</a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
