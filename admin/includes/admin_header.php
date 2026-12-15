<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminLogin();
$pdo = getDB();
$flash = getFlash();
$adminPage = $adminPage ?? 'dashboard';
$adminTitle = $adminTitle ?? 'Admin Dashboard – Giftora';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($adminTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/admin.css')) ?>" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-wrapper">
  <!-- Sidebar -->
  <aside class="admin-sidebar p-3" id="adminSidebar">
    <div class="d-flex align-items-center justify-content-between px-2 py-2 mb-3 border-bottom border-secondary border-opacity-25">
      <a href="<?= e(url('admin/index.php')) ?>" class="text-white text-decoration-none d-flex align-items-center gap-2">
        <span class="rounded-3 d-grid place-items-center" style="width:36px;height:36px;background:var(--lavender-accent);"><i class="fa-solid fa-gift"></i></span>
        <span style="font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700;">Giftora</span>
      </a>
      <button class="btn btn-sm text-white d-lg-none" onclick="document.getElementById('adminSidebar').classList.remove('show')"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <nav class="nav flex-column flex-grow-1">
      <a class="nav-link <?= $adminPage === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('admin/index.php')) ?>"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
      <a class="nav-link <?= $adminPage === 'products' ? 'active' : '' ?>" href="<?= e(url('admin/products.php')) ?>"><i class="fa-solid fa-gift"></i> Products &amp; Stock</a>
      <a class="nav-link <?= $adminPage === 'categories' ? 'active' : '' ?>" href="<?= e(url('admin/categories.php')) ?>"><i class="fa-solid fa-layer-group"></i> Categories</a>
      <a class="nav-link <?= $adminPage === 'orders' ? 'active' : '' ?>" href="<?= e(url('admin/orders.php')) ?>"><i class="fa-solid fa-box-open"></i> Orders</a>
      <a class="nav-link <?= $adminPage === 'customers' ? 'active' : '' ?>" href="<?= e(url('admin/customers.php')) ?>"><i class="fa-solid fa-users"></i> Customers</a>
      <a class="nav-link <?= $adminPage === 'coupons' ? 'active' : '' ?>" href="<?= e(url('admin/coupons.php')) ?>"><i class="fa-solid fa-tags"></i> Coupons</a>
      <a class="nav-link <?= $adminPage === 'reviews' ? 'active' : '' ?>" href="<?= e(url('admin/reviews.php')) ?>"><i class="fa-solid fa-star"></i> Reviews</a>
      <a class="nav-link <?= $adminPage === 'banners' ? 'active' : '' ?>" href="<?= e(url('admin/banners.php')) ?>"><i class="fa-solid fa-panorama"></i> Banners &amp; Featured</a>
      <a class="nav-link <?= $adminPage === 'reports' ? 'active' : '' ?>" href="<?= e(url('admin/reports.php')) ?>"><i class="fa-solid fa-chart-line"></i> Sales Reports</a>
    </nav>

    <div class="pt-3 border-top border-secondary border-opacity-25">
      <a class="nav-link" href="<?= e(url('index.php')) ?>" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Storefront</a>
      <a class="nav-link text-danger" href="<?= e(url('admin/logout.php')) ?>"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
    </div>
  </aside>

  <!-- Main Content Area -->
  <div class="admin-main">
    <header class="admin-topbar d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-secondary btn-sm d-lg-none" onclick="document.getElementById('adminSidebar').classList.toggle('show')">
          <i class="fa-solid fa-bars"></i>
        </button>
        <h5 class="mb-0 fw-bold" style="color:#261C2E;"><?= e($adminHeading ?? 'Dashboard') ?></h5>
      </div>
      <div class="d-flex align-items-center gap-3 small">
        <span class="text-muted d-none sm-inline">Signed in as <strong><?= e($_SESSION['admin_name'] ?? 'Admin') ?></strong></span>
        <span class="badge rounded-pill" style="background:#F3EEF8;color:#5B3E69;"><?= e(ucwords(str_replace('_', ' ', $_SESSION['admin_role'] ?? 'admin'))) ?></span>
      </div>
    </header>

    <div class="p-4 flex-grow-1">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
