<?php
/**
 * Giftora – Cart & Coupon Action Endpoint (AJAX + Form POST)
 */

require_once __DIR__ . '/../includes/auth.php';

$pdo = getDB();
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function respondCart(bool $isAjax, array $payload, string $redirectPath = 'cart.php'): void
{
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode($payload);
        exit;
    }
    setFlash($payload['success'] ? 'success' : 'danger', $payload['message'] ?? 'Updated.');
    redirect($redirectPath);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    respondCart($isAjax, ['success' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
}

$action = $_POST['action'] ?? '';
$cartId = getOrCreateCartId($pdo);

if ($action === 'add') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity  = max(1, min(20, (int)($_POST['quantity'] ?? 1)));

    $stmt = $pdo->prepare('SELECT id, name, stock_quantity FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        respondCart($isAjax, ['success' => false, 'message' => 'Product not found.']);
    }
    if ((int)$product['stock_quantity'] < $quantity) {
        respondCart($isAjax, ['success' => false, 'message' => 'Requested quantity exceeds available stock.']);
    }

    $wrapStyle = $_POST['gift_wrap'] ?? 'None';
    if (!array_key_exists($wrapStyle, GIFT_WRAP_OPTIONS)) {
        $wrapStyle = 'None';
    }
    $wrapFee = GIFT_WRAP_OPTIONS[$wrapStyle];

    $cardStyle = $_POST['greeting_card'] ?? 'None';
    if (!array_key_exists($cardStyle, GREETING_CARD_OPTIONS)) {
        $cardStyle = 'None';
    }
    $cardFee = GREETING_CARD_OPTIONS[$cardStyle];

    $recipientName = trim(substr((string)($_POST['recipient_name'] ?? ''), 0, 120));
    $giftMessage   = trim(substr((string)($_POST['gift_message'] ?? ''), 0, 300));
    $deliveryDate  = trim((string)($_POST['delivery_date'] ?? ''));
    if ($deliveryDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deliveryDate)) {
        $deliveryDate = '';
    }

    // Merge if identical product + customization already in cart
    $check = $pdo->prepare(
        'SELECT id, quantity FROM cart_items
         WHERE cart_id = ? AND product_id = ? AND gift_wrap = ? AND greeting_card = ?
           AND COALESCE(gift_message, "") = ? AND COALESCE(recipient_name, "") = ?
           AND COALESCE(delivery_date, "") = ?
         LIMIT 1'
    );
    $check->execute([$cartId, $productId, $wrapStyle, $cardStyle, $giftMessage, $recipientName, $deliveryDate]);
    $existing = $check->fetch();

    if ($existing) {
        $newQty = min((int)$product['stock_quantity'], (int)$existing['quantity'] + $quantity);
        $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
        $upd->execute([$newQty, $existing['id']]);
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity, gift_wrap, gift_wrap_fee, greeting_card, greeting_card_fee, gift_message, recipient_name, delivery_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $cartId,
            $productId,
            $quantity,
            $wrapStyle,
            $wrapFee,
            $cardStyle,
            $cardFee,
            $giftMessage !== '' ? $giftMessage : null,
            $recipientName !== '' ? $recipientName : null,
            $deliveryDate !== '' ? $deliveryDate : null,
        ]);
    }

    respondCart($isAjax, [
        'success'    => true,
        'message'    => 'Added "' . $product['name'] . '" to your gift bag.',
        'cart_count' => getCartCount($pdo),
    ], 'cart.php');
}

if ($action === 'update') {
    $itemId   = (int)($_POST['item_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);

    if ($quantity <= 0) {
        $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND cart_id = ?');
        $del->execute([$itemId, $cartId]);
        respondCart($isAjax, ['success' => true, 'message' => 'Item removed from bag.', 'cart_count' => getCartCount($pdo)]);
    }

    $stmt = $pdo->prepare(
        'SELECT ci.id, p.stock_quantity FROM cart_items ci
         INNER JOIN products p ON p.id = ci.product_id
         WHERE ci.id = ? AND ci.cart_id = ? LIMIT 1'
    );
    $stmt->execute([$itemId, $cartId]);
    $row = $stmt->fetch();

    if (!$row) {
        respondCart($isAjax, ['success' => false, 'message' => 'Cart item not found.']);
    }

    $clamped = min((int)$row['stock_quantity'], max(1, $quantity));
    $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
    $upd->execute([$clamped, $itemId]);

    respondCart($isAjax, ['success' => true, 'message' => 'Cart updated.', 'cart_count' => getCartCount($pdo)]);
}

if ($action === 'remove') {
    $itemId = (int)($_POST['item_id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND cart_id = ?');
    $del->execute([$itemId, $cartId]);
    respondCart($isAjax, ['success' => true, 'message' => 'Item removed from your gift bag.', 'cart_count' => getCartCount($pdo)]);
}

if ($action === 'apply_coupon') {
    $code = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));
    $items = getCartItems($pdo);
    $subtotal = array_sum(array_column($items, 'line_subtotal'));
    $res = validateCoupon($pdo, $code, (float)$subtotal);

    if ($res['valid']) {
        $_SESSION['applied_coupon'] = $res['coupon']['code'];
        respondCart($isAjax, ['success' => true, 'message' => $res['message']]);
    }
    respondCart($isAjax, ['success' => false, 'message' => $res['message']]);
}

if ($action === 'remove_coupon') {
    unset($_SESSION['applied_coupon']);
    respondCart($isAjax, ['success' => true, 'message' => 'Coupon removed.']);
}

respondCart($isAjax, ['success' => false, 'message' => 'Unknown cart action.']);
