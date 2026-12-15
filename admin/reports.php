<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();
$pdo = getDB();

$from = trim((string)($_GET['from'] ?? date('Y-m-01', strtotime('-2 months'))));
$to   = trim((string)($_GET['to'] ?? date('Y-m-d')));

// CSV Export
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="giftora-sales-report-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order #', 'Date', 'Customer', 'Status', 'Subtotal', 'Discount', 'Total']);
    $stmt = $pdo->prepare("
      SELECT o.order_number, o.created_at, u.full_name, o.status, o.subtotal, o.discount_amount, o.total_amount
      FROM orders o INNER JOIN users u ON u.id = o.user_id
      WHERE DATE(o.created_at) BETWEEN ? AND ?
      ORDER BY o.created_at DESC
    ");
    $stmt->execute([$from, $to]);
    foreach ($stmt->fetchAll() as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

$adminPage = 'reports';
$adminTitle = 'Sales Reports – Giftora Admin';
$adminHeading = 'Sales & Category Performance Reports';
require_once __DIR__ . '/includes/admin_header.php';

$summaryStmt = $pdo->prepare("
  SELECT COUNT(*) AS total_orders,
         COALESCE(SUM(CASE WHEN status != 'Cancelled' THEN total_amount ELSE 0 END), 0) AS net_revenue,
         COALESCE(SUM(discount_amount), 0) AS total_discounts,
         COALESCE(AVG(CASE WHEN status != 'Cancelled' THEN total_amount END), 0) AS avg_order
  FROM orders
  WHERE DATE(created_at) BETWEEN ? AND ?
");
$summaryStmt->execute([$from, $to]);
$summary = $summaryStmt->fetch();

$catStmt = $pdo->prepare("
  SELECT c.name, COALESCE(SUM(oi.line_total), 0) AS revenue, COALESCE(SUM(oi.quantity), 0) AS units
  FROM categories c
  LEFT JOIN products p ON p.category_id = c.id
  LEFT JOIN order_items oi ON oi.product_id = p.id
  LEFT JOIN orders o ON o.id = oi.order_id AND o.status != 'Cancelled' AND DATE(o.created_at) BETWEEN ? AND ?
  GROUP BY c.id
  ORDER BY revenue DESC
");
$catStmt->execute([$from, $to]);
$catSales = $catStmt->fetchAll();
?>

<form method="get" class="admin-card p-3 px-4 mb-4 d-flex flex-wrap align-items-end justify-content-between gap-3">
  <div class="d-flex flex-wrap gap-3 align-items-end">
    <div>
      <label class="form-label small fw-semibold mb-1">From Date</label>
      <input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>">
    </div>
    <div>
      <label class="form-label small fw-semibold mb-1">To Date</label>
      <input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>">
    </div>
    <button type="submit" class="btn btn-dark btn-sm rounded-pill px-4">Generate Report</button>
  </div>
  <a href="<?= e(url('admin/reports.php?from=' . urlencode($from) . '&to=' . urlencode($to) . '&export=csv')) ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3">
    <i class="fa-solid fa-file-csv me-1"></i>Export CSV
  </a>
</form>

<div class="row g-3 mb-4">
  <div class="col-md-3"><div class="stat-card"><div class="small text-muted">Net Revenue</div><div class="fs-4 fw-bold mt-1"><?= formatPrice((float)$summary['net_revenue']) ?></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="small text-muted">Orders in Period</div><div class="fs-4 fw-bold mt-1"><?= (int)$summary['total_orders'] ?></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="small text-muted">Average Order Value</div><div class="fs-4 fw-bold mt-1"><?= formatPrice((float)$summary['avg_order']) ?></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="small text-muted">Discounts Given</div><div class="fs-4 fw-bold mt-1"><?= formatPrice((float)$summary['total_discounts']) ?></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="admin-card p-4 h-100">
      <h6 class="fw-bold mb-3">Revenue by Category</h6>
      <canvas id="catSalesChart" height="150"></canvas>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="admin-card overflow-hidden h-100">
      <div class="p-3 px-4 border-bottom fw-bold small">Category Breakdown</div>
      <table class="table table-sm align-middle mb-0 admin-table small">
        <thead><tr><th class="ps-4">Category</th><th class="text-center">Units</th><th class="text-end pe-4">Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($catSales as $cs): ?>
            <tr>
              <td class="ps-4"><?= e($cs['name']) ?></td>
              <td class="text-center"><?= (int)$cs['units'] ?></td>
              <td class="text-end pe-4 fw-bold"><?= formatPrice((float)$cs['revenue']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('catSalesChart');
  if (ctx) {
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode(array_column($catSales, 'name')) ?>,
        datasets: [{
          label: 'Revenue (₹)',
          data: <?= json_encode(array_map(fn($r) => (float)$r['revenue'], $catSales)) ?>,
          backgroundColor: '#7B5EA7',
          borderRadius: 8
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
});
</script>
