<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php"); exit;
}

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$page_title = 'Dashboard';
$base_path  = '../';

// ─── Role-based stats ───────────────────────────────────────────────

if ($role === 'admin') {
    $total_products = $conn->query("SELECT COUNT(*) AS n FROM product")->fetch_assoc()['n'];
    $total_orders   = $conn->query("SELECT COUNT(*) AS n FROM orders")->fetch_assoc()['n'];
    $total_customers= $conn->query("SELECT COUNT(*) AS n FROM customer")->fetch_assoc()['n'];
    $total_revenue  = $conn->query("SELECT COALESCE(SUM(total_amount),0) AS n FROM orders")->fetch_assoc()['n'];

    // Chart: orders per product (top 8)
    $chart_res = $conn->query("
        SELECT p.name, SUM(od.quantity) AS sold
        FROM order_details od
        JOIN product p ON p.product_id = od.product_id
        GROUP BY od.product_id ORDER BY sold DESC LIMIT 8
    ");
    $chart_labels = []; $chart_vals = [];
    while ($r = $chart_res->fetch_assoc()) {
        $chart_labels[] = $r['name'];
        $chart_vals[]   = (int)$r['sold'];
    }

    // Chart: stock levels (top 8)
    $stock_res = $conn->query("SELECT name, stock FROM product ORDER BY stock DESC LIMIT 8");
    $stock_labels = []; $stock_vals = [];
    while ($r = $stock_res->fetch_assoc()) {
        $stock_labels[] = $r['name'];
        $stock_vals[]   = (int)$r['stock'];
    }

} elseif ($role === 'manager') {
    $in_stock     = $conn->query("SELECT COALESCE(SUM(stock),0) AS n FROM product")->fetch_assoc()['n'];
    $pending      = $conn->query("SELECT COUNT(*) AS n FROM orders WHERE status='pending'")->fetch_assoc()['n'];
    $low_stock    = $conn->query("SELECT COUNT(*) AS n FROM product WHERE stock < 10")->fetch_assoc()['n'];
    $total_suppliers = $conn->query("SELECT COUNT(*) AS n FROM supplier")->fetch_assoc()['n'];

    // Sales by category chart
    $cat_res = $conn->query("
        SELECT c.name, SUM(od.quantity) AS sold
        FROM order_details od
        JOIN product p ON p.product_id = od.product_id
        JOIN category c ON c.category_id = p.category_id
        GROUP BY c.category_id ORDER BY sold DESC LIMIT 8
    ");
    $chart_labels = []; $chart_vals = [];
    while ($r = $cat_res->fetch_assoc()) {
        $chart_labels[] = $r['name'];
        $chart_vals[]   = (int)$r['sold'];
    }

} elseif ($role === 'cashier') {
    $today_orders   = $conn->query("SELECT COUNT(*) AS n FROM orders WHERE order_date = CURDATE()")->fetch_assoc()['n'];
    $products_count = $conn->query("SELECT COUNT(*) AS n FROM product WHERE stock > 0")->fetch_assoc()['n'];
    $pending_orders = $conn->query("SELECT COUNT(*) AS n FROM orders WHERE status='pending'")->fetch_assoc()['n'];
    $total_today_rev= $conn->query("SELECT COALESCE(SUM(total_amount),0) AS n FROM orders WHERE order_date = CURDATE()")->fetch_assoc()['n'];

} elseif ($role === 'customer') {
    $username = $_SESSION['username'];
    // Find this customer's customer_id
    $cust_res = $conn->query("SELECT customer_id FROM customer WHERE email = '" . $conn->real_escape_string($username) . "' LIMIT 1");
    $cust_row = $cust_res ? $cust_res->fetch_assoc() : null;
    $cust_id  = $cust_row['customer_id'] ?? 0;

    $my_orders    = $conn->query("SELECT COUNT(*) AS n FROM orders WHERE customer_id = $cust_id")->fetch_assoc()['n'];
    $my_pending   = $conn->query("SELECT COUNT(*) AS n FROM orders WHERE customer_id = $cust_id AND status='pending'")->fetch_assoc()['n'];
    $avail_products= $conn->query("SELECT COUNT(*) AS n FROM product WHERE stock > 0")->fetch_assoc()['n'];
    $my_total_spent= $conn->query("SELECT COALESCE(SUM(total_amount),0) AS n FROM orders WHERE customer_id = $cust_id")->fetch_assoc()['n'];

    // Recent orders
    $recent_orders = $conn->query("
        SELECT o.order_id, o.order_date, o.status, o.total_amount
        FROM orders o WHERE o.customer_id = $cust_id
        ORDER BY o.order_date DESC LIMIT 5
    ");
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1>
      <?php
      $greet = date('H') < 12 ? 'Good morning' : (date('H') < 17 ? 'Good afternoon' : 'Good evening');
      echo $greet . ', ' . htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) . '! 👋';
      ?>
    </h1>
    <div class="breadcrumb-sub">
      <?php
      $role_desc = [
        'admin'   => "You have full access to all system modules.",
        'manager' => "Manage products, suppliers, and monitor orders.",
        'cashier' => "Process orders and manage today's sales.",
        'customer'=> "Browse products and track your orders.",
      ];
      echo $role_desc[$role] ?? '';
      ?>
    </div>
  </div>
  <span class="badge badge-<?= $role ?>">
    <i class="bi bi-shield-check"></i> <?= ucfirst($role) ?>
  </span>
</div>

<!-- ═══════════════ ADMIN ═══════════════ -->
<?php if ($role === 'admin'): ?>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="bi bi-box-seam-fill"></i></div>
    <div>
      <div class="stat-value"><?= number_format($total_products) ?></div>
      <div class="stat-label">Total Products</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="bi bi-receipt-cutoff"></i></div>
    <div>
      <div class="stat-value"><?= number_format($total_orders) ?></div>
      <div class="stat-label">Total Orders</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple"><i class="bi bi-people-fill"></i></div>
    <div>
      <div class="stat-value"><?= number_format($total_customers) ?></div>
      <div class="stat-label">Total Customers</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="bi bi-currency-dollar"></i></div>
    <div>
      <div class="stat-value">$<?= number_format($total_revenue, 2) ?></div>
      <div class="stat-label">Total Revenue</div>
    </div>
  </div>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
  <div class="chart-card">
    <h5><i class="bi bi-bar-chart-fill"></i> Top Products by Orders</h5>
    <canvas id="ordersChart" height="200"></canvas>
  </div>
  <div class="chart-card">
    <h5><i class="bi bi-pie-chart-fill"></i> Stock Distribution</h5>
    <canvas id="stockChart" height="200"></canvas>
  </div>
</div>

<script>
new Chart(document.getElementById('ordersChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($chart_labels) ?>,
    datasets: [{ label: 'Units Sold', data: <?= json_encode($chart_vals) ?>,
      backgroundColor: 'rgba(59,130,246,0.7)', borderColor: '#3b82f6',
      borderWidth: 2, borderRadius: 6 }]
  },
  options: { responsive: true, plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
              x: { grid: { display: false } } } }
});
new Chart(document.getElementById('stockChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($stock_labels) ?>,
    datasets: [{ data: <?= json_encode($stock_vals) ?>,
      backgroundColor: ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#ec4899','#84cc16'],
      borderWidth: 2, borderColor: '#fff' }]
  },
  options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } } }
});
</script>

<!-- ═══════════════ MANAGER ═══════════════ -->
<?php elseif ($role === 'manager'): ?>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="bi bi-boxes"></i></div>
    <div><div class="stat-value"><?= number_format($in_stock) ?></div><div class="stat-label">Total Stock Units</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="bi bi-hourglass-split"></i></div>
    <div><div class="stat-value"><?= number_format($pending) ?></div><div class="stat-label">Pending Orders</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red"><i class="bi bi-exclamation-triangle-fill"></i></div>
    <div><div class="stat-value"><?= number_format($low_stock) ?></div><div class="stat-label">Low Stock Products (&lt;10)</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon cyan"><i class="bi bi-truck-front-fill"></i></div>
    <div><div class="stat-value"><?= number_format($total_suppliers) ?></div><div class="stat-label">Suppliers</div></div>
  </div>
</div>

<?php if (!empty($chart_labels)): ?>
<div class="chart-card" style="max-width:560px;">
  <h5><i class="bi bi-pie-chart-fill"></i> Sales by Category</h5>
  <canvas id="catChart" height="220"></canvas>
</div>
<script>
new Chart(document.getElementById('catChart'), {
  type: 'pie',
  data: {
    labels: <?= json_encode($chart_labels) ?>,
    datasets: [{ data: <?= json_encode($chart_vals) ?>,
      backgroundColor: ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4'],
      borderWidth: 2, borderColor: '#fff' }]
  },
  options: { responsive: true, plugins: { legend: { position: 'right' } } }
});
</script>
<?php endif; ?>

<?php if ($low_stock > 0): ?>
<div class="alert alert-warning" style="margin-top:20px;">
  <i class="bi bi-exclamation-triangle-fill"></i>
  <strong>Warning:</strong> <?= $low_stock ?> product(s) have low stock (below 10 units).
  <a href="products.php" class="btn btn-sm btn-warning" style="margin-left:12px;">View Products</a>
</div>
<?php endif; ?>

<!-- ═══════════════ CASHIER ═══════════════ -->
<?php elseif ($role === 'cashier'): ?>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="bi bi-calendar-check-fill"></i></div>
    <div><div class="stat-value"><?= number_format($today_orders) ?></div><div class="stat-label">Today's Orders</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="bi bi-box-seam-fill"></i></div>
    <div><div class="stat-value"><?= number_format($products_count) ?></div><div class="stat-label">Products Available</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="bi bi-hourglass-split"></i></div>
    <div><div class="stat-value"><?= number_format($pending_orders) ?></div><div class="stat-label">Pending Orders</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon cyan"><i class="bi bi-currency-dollar"></i></div>
    <div><div class="stat-value">$<?= number_format($total_today_rev, 2) ?></div><div class="stat-label">Today's Revenue</div></div>
  </div>
</div>

<div style="display:flex; gap:12px; flex-wrap:wrap;">
  <a href="orders.php" class="btn btn-primary"><i class="bi bi-plus-circle-fill"></i> New Order</a>
  <a href="products.php" class="btn btn-secondary"><i class="bi bi-box-seam-fill"></i> View Products</a>
</div>

<!-- ═══════════════ CUSTOMER ═══════════════ -->
<?php elseif ($role === 'customer'): ?>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="bi bi-shop"></i></div>
    <div><div class="stat-value"><?= number_format($avail_products) ?></div><div class="stat-label">Available Products</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="bi bi-bag-check-fill"></i></div>
    <div><div class="stat-value"><?= number_format($my_orders) ?></div><div class="stat-label">My Total Orders</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="bi bi-hourglass"></i></div>
    <div><div class="stat-value"><?= number_format($my_pending) ?></div><div class="stat-label">Pending Orders</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple"><i class="bi bi-wallet2"></i></div>
    <div><div class="stat-value">$<?= number_format($my_total_spent, 2) ?></div><div class="stat-label">Total Spent</div></div>
  </div>
</div>

<div class="table-wrapper" style="margin-top:8px;">
  <div class="table-toolbar">
    <span class="table-title"><i class="bi bi-clock-history"></i> Recent Orders</span>
    <a href="my_orders.php" class="btn btn-sm btn-primary">View All</a>
  </div>
  <table class="data-table">
    <thead>
      <tr><th>Order ID</th><th>Date</th><th>Total</th><th>Status</th></tr>
    </thead>
    <tbody>
      <?php if ($recent_orders && $recent_orders->num_rows > 0):
            while ($o = $recent_orders->fetch_assoc()): ?>
        <tr>
          <td>#<?= $o['order_id'] ?></td>
          <td><?= $o['order_date'] ?></td>
          <td>$<?= number_format($o['total_amount'], 2) ?></td>
          <td><?php
            $s = strtolower($o['status'] ?? 'pending');
            $badge = ['pending'=>'warning','completed'=>'success','cancelled'=>'danger','delivered'=>'info'][$s] ?? 'secondary';
            echo "<span class='badge badge-$badge'>" . ucfirst($s) . "</span>";
          ?></td>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="4" class="empty-state"><div class="empty-icon">📦</div><p>No orders yet.</p></td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
