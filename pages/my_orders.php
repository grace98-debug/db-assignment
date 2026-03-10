<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }
$role = $_SESSION['role'];
if ($role !== 'customer') { header("Location: orders.php"); exit; }

$page_title = 'My Orders';
$base_path  = '../';

// Find customer_id from email (username = email due to trigger)
$username = $conn->real_escape_string($_SESSION['username']);
$cust_res = $conn->query("SELECT customer_id, name FROM customer WHERE email='$username' LIMIT 1");
$cust     = $cust_res ? $cust_res->fetch_assoc() : null;
$cust_id  = $cust['customer_id'] ?? 0;

// Fetch my orders with details
$orders = $conn->query("
    SELECT o.order_id, o.order_date, o.status, o.total_amount
    FROM orders o
    WHERE o.customer_id = $cust_id
    ORDER BY o.order_id DESC
");

require_once __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-bag-check-fill" style="color:#3b82f6;"></i> My Orders</h1>
    <div class="breadcrumb-sub">Track all your orders</div>
  </div>
</div>

<div class="table-wrapper">
  <div class="table-toolbar">
    <span class="table-title">Order History</span>
  </div>
  <table class="data-table">
    <thead>
      <tr>
        <th>Order #</th>
        <th>Date</th>
        <th>Items</th>
        <th>Total</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($orders && $orders->num_rows > 0):
            while ($o = $orders->fetch_assoc()):
              $s = strtolower($o['status'] ?? 'pending');
              $badge = ['pending'=>'warning','completed'=>'success','cancelled'=>'danger','delivered'=>'info'][$s] ?? 'secondary';

              // Get order details
              $detail_res = $conn->query("
                  SELECT p.name, od.quantity, od.price
                  FROM order_details od
                  JOIN product p ON p.product_id = od.product_id
                  WHERE od.order_id = {$o['order_id']}
              ");
      ?>
        <tr>
          <td><strong>#<?= $o['order_id'] ?></strong></td>
          <td><?= $o['order_date'] ?></td>
          <td>
            <?php while ($d = $detail_res->fetch_assoc()): ?>
              <div style="font-size:12.5px; color:#475569;">
                <?= htmlspecialchars($d['name']) ?> × <?= $d['quantity'] ?>
                <span style="color:#94a3b8;">($<?= number_format($d['price'] * $d['quantity'], 2) ?>)</span>
              </div>
            <?php endwhile; ?>
          </td>
          <td><strong>$<?= number_format($o['total_amount'], 2) ?></strong></td>
          <td><span class="badge badge-<?= $badge ?>"><?= ucfirst($s) ?></span></td>
        </tr>
      <?php endwhile; else: ?>
        <tr>
          <td colspan="5">
            <div class="empty-state">
              <div class="empty-icon">📦</div>
              <p>You haven't placed any orders yet.</p>
            </div>
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
