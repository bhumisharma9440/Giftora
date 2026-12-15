<?php
/**
 * Giftora – Wishlist Toggle Endpoint
 */

require_once __DIR__ . '/../includes/auth.php';

$pdo = getDB();
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function respondWishlist(bool $isAjax, array $payload): void
{
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode($payload);
        exit;
    }
    setFlash($payload['success'] ? 'success' : 'warning', $payload['message'] ?? 'Updated.');
    redirect('wishlist.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    respondWishlist($isAjax, ['success' => false, 'message' => 'Invalid security token.']);
}

if (!isCustomerLoggedIn()) {
    if ($isAjax) {
        respondWishlist(true, ['success' => false, 'require_login' => true, 'message' => 'Please sign in first.']);
    }
    requireCustomerLogin();
}

$userId    = (int)$_SESSION['user_id'];
$productId = (int)($_POST['product_id'] ?? 0);

if ($productId <= 0) {
    respondWishlist($isAjax, ['success' => false, 'message' => 'Invalid product.']);
}

$check = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1');
$check->execute([$userId, $productId]);
$existing = $check->fetch();

if ($existing) {
    $del = $pdo->prepare('DELETE FROM wishlist WHERE id = ?');
    $del->execute([$existing['id']]);
    $inWishlist = false;
    $msg = 'Removed from your wishlist.';
} else {
    $ins = $pdo->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)');
    $ins->execute([$userId, $productId]);
    $inWishlist = true;
    $msg = 'Saved to your wishlist!';
}

respondWishlist($isAjax, [
    'success'        => true,
    'in_wishlist'    => $inWishlist,
    'wishlist_count' => getWishlistCount($pdo),
    'message'        => $msg,
]);
