<?php
/**
 * Giftora – Session Authentication & Role-Based Access Control
 */

require_once __DIR__ . '/functions.php';

function isCustomerLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function currentCustomer(PDO $pdo): ?array
{
    if (!isCustomerLoggedIn()) {
        return null;
    }
    static $cached = null;
    if ($cached !== null && (int)$cached['id'] === (int)$_SESSION['user_id']) {
        return $cached;
    }
    $stmt = $pdo->prepare('SELECT id, full_name, email, phone, is_active, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || !(int)$user['is_active']) {
        unset($_SESSION['user_id'], $_SESSION['user_name']);
        return null;
    }
    $cached = $user;
    return $cached;
}

function requireCustomerLogin(): void
{
    if (!isCustomerLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? url('index.php');
        setFlash('warning', 'Please sign in to continue.');
        redirect('customer/login.php');
    }
}

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']);
}

function requireAdminLogin(): void
{
    if (!isAdminLoggedIn()) {
        setFlash('warning', 'Admin authentication required.');
        redirect('admin/login.php');
    }
}
