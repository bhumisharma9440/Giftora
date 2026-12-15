<?php
$adminPage = 'dashboard';
$adminTitle = 'Dashboard – Giftora Admin';
$adminHeading = 'Store Overview & Analytics';
require_once __DIR__ . '/includes/admin_header.php';

// KPI Metrics
$totalRevenue  = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'Cancelled'")->fetchColumn();
$totalOrders   = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalUsers    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();
$lowStockCount = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock_quantity <= low_stock_threshold AND is_active = 1')->fetchColumn();

// Recent Orders
$recentOrders = $pdo->query('
  SELECT o.*, u.full_name AS customer_name
  FROM orders o
  INNER JOIN users u ON u.id = o.user_id
  ORDER BY o.created_at DESC
  LIMIT 6
')->fetchAll();

// Best-Selling Products
$bestSelling = $pdo->query('
  SELECT p.id, p.name, p.sku, p.stock_quantity, COALESCE(SUM(oi.quantity), 0) AS units_sold, COALESCE(SUM(oi.line_total), 0) AS revenue
  FROM products p
  LEFT JOIN order_items oi ON oi.product_id = p.id
  GROUP BY p.id
  ORDER BY units_sold DESC, p.views_count DESC
  LIMIT 5
')->fetchAll();

// Low Stock Products
$lowStockProducts = $pdo->query('
  SELECT id, name, sku, stock_quantity, low_stock_threshold
  FROM products
  WHERE stock_quantity <= low_stock_threshold
  ORDER BY stock_quantity ASC
  LIMIT 5
')->fetchAll();

// Chart 1: Sales by Date (Last 10 order dates)
$salesRows = $pdo->query("
  SELECT DATE(created_at) AS sale_day, SUM(total_amount) AS daily_total
  FROM orders
  WHERE status != 'Cancelled'
  GROUP BY DATE(created_at)
  ORDER BY sale_day ASC
  LIMIT 12
")->fetchAll();
$chartLabels = array_map(fn($r) => date('d M', strtotime($r['sale_day'])), $salesRows);
$chartValues = array_map(fn($r) => (float)$r['daily_total'], $salesRows);

// Chart 2: Orders by Status
$statusRows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status')->fetchAll();
$statusLabels = array_column($statusRows, 'status');
$statusValues = array_map('intval', array_column($statusRows, 'cnt'));
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon mb-3" style="background:#F3EEF8;color:#7B5EA7;"><i class="fa-solid fa-indian-rupee-sign"></i></div>
      <div class="small text-muted">Total Revenue</div>
      <div class="fs-5 fw-bold mt-1"><?= formatPrice($totalRevenue) ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon mb-3" style="background:#E8F4FD;color:#2B6CB0;"><i class="fa-solid fa-bag-shopping"></i></div>
      <div class="small text-muted">Total Orders</div>
      <div class="fs-5 fw-bold mt-1"><?= $totalOrders ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon mb-3" style="background:#EDF7ED;color:#2E7D32;"><i class="fa-solid fa-users"></i></div>
      <div class="small text-muted">Customers</div>
      <div class="fs-5 fw-bold mt-1"><?= $totalUsers ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon mb-3" style="background:#FDF3E7;color:#B76E1A;"><i class="fa-solid fa-gift"></i></div>
      <div class="small text-muted">Products</div>
      <div class="fs-5 fw-bold mt-1"><?= $totalProducts ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon mb-3" style="background:#FFF8E1;color:#B28704;"><i class="fa-regular fa-clock"></i></div>
      <div class="small text-muted">Pending Orders</div>
      <div class="fs-5 fw-bold mt-1"><?= $pendingOrders ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon mb-3" style="background:#FDECEC;color:#C62828;"><i class="fa-solid fa-triangle-exclamation"></i></div>
      <div class="small text-muted">Low Stock</div>
      <div class="fs-5 fw-bold mt-1"><?= $lowStockCount ?></div>
    </div>
  </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="admin-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Sales Revenue Analytics</h6>
        <a href="<?= e(url('admin/reports.php')) ?>" class="small text-decoration-none" style="color:#7B5EA7;">Full Reports &rarr;</a>
      </div>
      <canvas id="revenueChart" height="110"></canvas>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="admin-card p-4 h-100">
      <h6 class="fw-bold mb-3">Orders by Status</h6>
      <canvas id="statusChart" height="200"></canvas>
    </div>
  </div>
</div>

<!-- Tables Row -->
<div class="row g-4">
  <div class="col-lg-7">
    <div class="admin-card overflow-hidden">
      <div class="p-3 px-4 d-flex justify-content-between align-items-center border-bottom">
        <h6 class="fw-bold mb-0">Recent Orders</h6>
        <a href="<?= e(url('admin/orders.php')) ?>" class="small text-decoration-none" style="color:#7B5EA7;">View All</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table small">
          <thead>
            <tr>
              <th class="ps-4">Order #</th>
              <th>Customer</th>
              <th>Total</th>
              <th>Status</th>
              <th class="text-end pe-4">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $ord): ?>
              <tr>
                <td class="ps-4 fw-bold"><?= e($ord['order_number']) ?></td>
                <td><?= e($ord['customer_name']) ?></td>
                <td class="fw-semibold"><?= formatPrice((float)$ord['total_amount']) ?></td>
                <td><span class="badge rounded-pill <?= statusBadgeClass($ord['status']) ?>"><?= e($ord['status']) ?></span></td>
                <td class="text-end pe-4">
                  <a href="<?= e(url('admin/order-view.php?id=' . (int)$ord['id'])) ?>" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-3">Manage</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="admin-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Best-Selling Products</h6>
      <div class="d-grid gap-3 small">
        <?php foreach ($bestSelling as $bp): ?>
          <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
            <div>
              <div class="fw-semibold"><?= e($bp['name']) ?></div>
              <div class="text-muted">SKU: <?= e($bp['sku']) ?> · Stock: <?= (int)$bp['stock_quantity'] ?></div>
            </div>
            <div class="text-end">
              <div class="fw-bold"><?= (int)$bp['units_sold'] ?> sold</div>
              <div class="text-muted"><?= formatPrice((float)$bp['revenue']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!empty($lowStockProducts)): ?>
      <div class="admin-card p-4 border-danger-subtle">
        <h6 class="fw-bold text-danger mb-3"><i class="fa-solid fa-triangle-exclamation me-2"></i>Low-Stock Alerts</h6>
        <div class="d-grid gap-2 small">
          <?php foreach ($lowStockProducts as $lp): ?>
            <div class="d-flex justify-content-between align-items-center">
              <span><?= e($lp['name']) ?></span>
              <a href="<?= e(url('admin/product-form.php?id=' . (int)$lp['id'])) ?>" class="badge bg-danger-subtle text-danger text-decoration-none rounded-pill">
                Only <?= (int)$lp['stock_quantity'] ?> left · Restock
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const revCtx = document.getElementById('revenueChart');
  if (revCtx) {
    new Chart(revCtx, {
      type: 'line',
      data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
          label: 'Revenue (₹)',
          data: <?= json_encode($chartValues) ?>,
          borderColor: '#7B5EA7',
          backgroundColor: 'rgba(123, 94, 167, 0.14)',
          borderWidth: 2.5,
          fill: true,
          tension: 0.35,
          pointBackgroundColor: '#2D2235',
          pointRadius: 4
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => '₹' + Number(ctx.raw).toLocaleString('en-IN', { minimumFractionDigits: 2 })
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: (v) => '₹' + Number(v).toLocaleString('en-IN')
            }
          }
        }
      }
    });
  }

  const statusCtx = document.getElementById('statusChart');
  if (statusCtx) {
    new Chart(statusCtx, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode($statusLabels) ?>,
        datasets: [{
          data: <?= json_encode($statusValues) ?>,
          backgroundColor: ['#F5B041', '#5DADE2', '#7B5EA7', '#52BE80', '#EC7063'],
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
      }
    });
  }
});
</script>
