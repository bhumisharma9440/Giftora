<?php
/**
 * Giftora – Core Helper Functions, Security, Cart & Pricing Utilities
 */

require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function formatPrice(float $amount): string
{
    $negative = $amount < 0;
    $abs = number_format(abs($amount), 2, '.', '');
    [$intPart, $decPart] = explode('.', $abs);

    // Indian numbering system grouping (e.g. 1,23,456.00)
    if (strlen($intPart) > 3) {
        $lastThree = substr($intPart, -3);
        $rest = substr($intPart, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $formattedInt = $rest . ',' . $lastThree;
    } else {
        $formattedInt = $intPart;
    }

    return ($negative ? '-' : '') . GIFTORA_CURRENCY . $formattedInt . '.' . $decPart;
}

function effectivePrice(array $product): float
{
    if (!empty($product['discount_price']) && (float)$product['discount_price'] > 0 && (float)$product['discount_price'] < (float)$product['price']) {
        return (float)$product['discount_price'];
    }
    return (float)$product['price'];
}

function discountPercent(array $product): int
{
    $price = (float)$product['price'];
    $disc  = effectivePrice($product);
    if ($price > 0 && $disc < $price) {
        return (int)round((($price - $disc) / $price) * 100);
    }
    return 0;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'item-' . time();
}

// ============================================================================
// Flash Notifications
// ============================================================================
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ============================================================================
// CSRF Protection
// ============================================================================
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ============================================================================
// Cart Helpers (Database-backed for both guests & logged-in customers)
// ============================================================================
function getOrCreateCartId(PDO $pdo): int
{
    $userId = $_SESSION['user_id'] ?? null;
    $sid    = session_id();

    if ($userId) {
        $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if ($row) {
            return (int)$row['id'];
        }
        $ins = $pdo->prepare('INSERT INTO cart (user_id, session_id) VALUES (?, ?)');
        $ins->execute([$userId, $sid]);
        return (int)$pdo->lastInsertId();
    }

    $stmt = $pdo->prepare('SELECT id FROM cart WHERE session_id = ? AND user_id IS NULL LIMIT 1');
    $stmt->execute([$sid]);
    $row = $stmt->fetch();
    if ($row) {
        return (int)$row['id'];
    }
    $ins = $pdo->prepare('INSERT INTO cart (user_id, session_id) VALUES (NULL, ?)');
    $ins->execute([$sid]);
    return (int)$pdo->lastInsertId();
}

function mergeGuestCartToUser(PDO $pdo, int $userId, string $oldSessionId): void
{
    $stmt = $pdo->prepare('SELECT id FROM cart WHERE session_id = ? AND user_id IS NULL LIMIT 1');
    $stmt->execute([$oldSessionId]);
    $guestCart = $stmt->fetch();
    if (!$guestCart) {
        return;
    }

    $guestCartId = (int)$guestCart['id'];
    $userCartId  = getOrCreateCartId($pdo);
    if ($guestCartId === $userCartId) {
        return;
    }

    $items = $pdo->prepare('SELECT * FROM cart_items WHERE cart_id = ?');
    $items->execute([$guestCartId]);
    foreach ($items->fetchAll() as $item) {
        $ins = $pdo->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity, gift_wrap, gift_wrap_fee, greeting_card, greeting_card_fee, gift_message, recipient_name, delivery_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $userCartId,
            $item['product_id'],
            $item['quantity'],
            $item['gift_wrap'],
            $item['gift_wrap_fee'],
            $item['greeting_card'],
            $item['greeting_card_fee'],
            $item['gift_message'],
            $item['recipient_name'],
            $item['delivery_date'],
        ]);
    }

    $del = $pdo->prepare('DELETE FROM cart WHERE id = ?');
    $del->execute([$guestCartId]);
}

function getCartItems(PDO $pdo): array
{
    $cartId = getOrCreateCartId($pdo);
    $sql = 'SELECT ci.*, p.name, p.slug, p.price, p.discount_price, p.stock_quantity,
                   (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS image_path
            FROM cart_items ci
            INNER JOIN products p ON p.id = ci.product_id
            WHERE ci.cart_id = ? AND p.is_active = 1
            ORDER BY ci.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cartId]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['unit_price'] = effectivePrice($row);
        $row['line_subtotal'] = $row['unit_price'] * (int)$row['quantity'];
        $row['line_extras'] = ((float)$row['gift_wrap_fee'] + (float)$row['greeting_card_fee']) * (int)$row['quantity'];
        $row['line_total'] = $row['line_subtotal'] + $row['line_extras'];
        if (empty($row['image_path'])) {
            $row['image_path'] = 'assets/images/products/candles.svg';
        }
    }
    return $rows;
}

function getCartCount(PDO $pdo): int
{
    $cartId = getOrCreateCartId($pdo);
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE cart_id = ?');
    $stmt->execute([$cartId]);
    return (int)$stmt->fetchColumn();
}

function getWishlistCount(PDO $pdo): int
{
    if (empty($_SESSION['user_id'])) {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return (int)$stmt->fetchColumn();
}

function getUserWishlistIds(PDO $pdo): array
{
    if (empty($_SESSION['user_id'])) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT product_id FROM wishlist WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

// ============================================================================
// Coupon & Cart Totals Calculation
// ============================================================================
function validateCoupon(PDO $pdo, string $code, float $subtotal): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['valid' => false, 'message' => 'Please enter a coupon code.'];
    }

    $stmt = $pdo->prepare('SELECT * FROM coupons WHERE code = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['valid' => false, 'message' => 'Invalid or inactive coupon code.'];
    }
    if (!empty($coupon['expires_at']) && strtotime($coupon['expires_at'] . ' 23:59:59') < time()) {
        return ['valid' => false, 'message' => 'This coupon has expired.'];
    }
    if (!empty($coupon['usage_limit']) && (int)$coupon['used_count'] >= (int)$coupon['usage_limit']) {
        return ['valid' => false, 'message' => 'This coupon has reached its usage limit.'];
    }
    if ($subtotal < (float)$coupon['min_order_amount']) {
        return [
            'valid' => false,
            'message' => 'Minimum order of ' . formatPrice((float)$coupon['min_order_amount']) . ' required for this coupon.',
        ];
    }

    $discount = 0.0;
    if ($coupon['discount_type'] === 'percentage') {
        $discount = round(($subtotal * (float)$coupon['discount_value']) / 100, 2);
        if (!empty($coupon['max_discount']) && $discount > (float)$coupon['max_discount']) {
            $discount = (float)$coupon['max_discount'];
        }
    } else {
        $discount = min($subtotal, (float)$coupon['discount_value']);
    }

    return [
        'valid'    => true,
        'coupon'   => $coupon,
        'discount' => $discount,
        'message'  => 'Coupon ' . $coupon['code'] . ' applied! You save ' . formatPrice($discount) . '.',
    ];
}

function calculateCartTotals(PDO $pdo, array $items, ?string $couponCode = null): array
{
    $subtotal = 0.0;
    $wrapTotal = 0.0;
    $cardTotal = 0.0;

    foreach ($items as $item) {
        $qty = (int)$item['quantity'];
        $subtotal  += $item['unit_price'] * $qty;
        $wrapTotal += (float)$item['gift_wrap_fee'] * $qty;
        $cardTotal += (float)$item['greeting_card_fee'] * $qty;
    }

    $discount = 0.0;
    $couponInfo = null;
    if ($couponCode && $subtotal > 0) {
        $res = validateCoupon($pdo, $couponCode, $subtotal);
        if ($res['valid']) {
            $discount = $res['discount'];
            $couponInfo = $res['coupon'];
        }
    }

    $shipping = ($subtotal <= 0 || $subtotal >= FREE_SHIPPING_THRESHOLD) ? 0.0 : STANDARD_SHIPPING_FEE;
    $grandTotal = max(0.0, round($subtotal - $discount + $wrapTotal + $cardTotal + $shipping, 2));

    return [
        'subtotal'     => round($subtotal, 2),
        'wrap_total'   => round($wrapTotal, 2),
        'card_total'   => round($cardTotal, 2),
        'discount'     => round($discount, 2),
        'shipping'     => round($shipping, 2),
        'grand_total'  => $grandTotal,
        'coupon'       => $couponInfo,
    ];
}

// ============================================================================
// Secure Image Upload Validation
// ============================================================================
function handleProductImageUpload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed with error code ' . ($file['error'] ?? -1)];
    }

    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Image size must be 3 MB or less.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, WEBP, and GIF images are allowed.'];
    }

    if (!is_dir(UPLOAD_PRODUCT_DIR)) {
        mkdir(UPLOAD_PRODUCT_DIR, 0755, true);
    }

    $filename = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowedMimes[$mime];
    $destPath = UPLOAD_PRODUCT_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Could not move uploaded file.'];
    }

    return ['ok' => true, 'path' => 'uploads/products/' . $filename];
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Pending'   => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'Confirmed' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        'Shipped'   => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
        'Delivered' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        'Cancelled' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        default     => 'bg-secondary-subtle text-secondary-emphasis',
    };
}
