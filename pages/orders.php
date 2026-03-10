<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }
$role = $_SESSION['role'];

// Customers → redirect to my_orders
if ($role === 'customer') { header("Location: my_orders.php"); exit; }

$page_title = 'Orders';
$base_path  = '../';

$can_create = in_array($role, ['admin', 'cashier']);
$can_delete = ($role === 'admin');

// Handle status update (admin only)
if ($role === 'admin' && isset($_POST['update_status'])) {
    $oid = (int)$_POST['order_id'];
    $st  = $conn->real_escape_string($_POST['status']);
    $conn->query("UPDATE orders SET status='$st' WHERE order_id=$oid");
    header("Location: orders.php?msg=updated"); exit;
}

// Handle delete (admin only)
if ($can_delete && isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $conn->query("DELETE FROM orders WHERE order_id=$did");
    header("Location: orders.php?msg=deleted"); exit;
}

// Fetch orders with customer name
$orders = $conn->query("
    SELECT o.order_id, c.name AS customer_name, o.order_date, o.status, o.total_amount
    FROM orders o
    LEFT JOIN customer c ON c.customer_id = o.customer_id
    ORDER BY o.order_id DESC
");

require_once __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-receipt-cutoff" style="color:#3b82f6;"></i> Orders</h1>
    <div class="breadcrumb-sub">View and manage all customer orders</div>
  </div>
  <?php if ($can_create): ?>
  <a href="order_form.php" class="btn btn-primary">
    <i class="bi bi-plus-circle-fill"></i> New Order
  </a>
  <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert <?= $_GET['msg']==='deleted'?'alert-warning':'alert-success' ?>" style="margin-bottom:16px;">
    <?= $_GET['msg']==='deleted' ? '🗑️ Order deleted.' : '✅ Order updated.' ?>
  </div>
<?php endif; ?>

<div class="table-wrapper">
  <div class="table-toolbar">
    <span class="table-title">All Orders</span>
    <input type="text" id="srch" class="form-control" placeholder="🔍 Search…" style="max-width:220px; padding:7px 12px;">
  </div>
  <table class="data-table" id="ordersTable">
    <thead>
      <tr>
        <th>Order ID</th>
        <th>Customer</th>
        <th>Date</th>
        <th>Total</th>
        <th>Status</th>
        <?php if ($role === 'admin'): ?><th>Actions</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php if ($orders && $orders->num_rows > 0):
            while ($o = $orders->fetch_assoc()):
              $s = strtolower($o['status'] ?? 'pending');
              $badge = ['pending'=>'warning','completed'=>'success','cancelled'=>'danger','delivered'=>'info'][$s] ?? 'secondary';
      ?>
        <tr>
          <td><strong>#<?= $o['order_id'] ?></strong></td>
          <td><?= htmlspecialchars($o['customer_name'] ?? '—') ?></td>
          <td><?= $o['order_date'] ?></td>
          <td>$<?= number_format($o['total_amount'], 2) ?></td>
          <td><span class="badge badge-<?= $badge ?>"><?= ucfirst($s) ?></span></td>
          <?php if ($role === 'admin'): ?>
          <td style="white-space:nowrap;">
            <!-- Quick status update -->
            <form method="POST" style="display:inline-flex; gap:4px; align-items:center;">
              <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
              <select name="status" class="form-control" style="padding:4px 8px; font-size:12px; width:auto; border-radius:6px;">
                <?php foreach(['pending','completed','delivered','cancelled'] as $st): ?>
                  <option value="<?= $st ?>" <?= $st===$s?'selected':'' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" name="update_status" class="btn btn-sm btn-primary">
                <i class="bi bi-check-lg"></i>
              </button>
            </form>
            <a href="orders.php?delete=<?= $o['order_id'] ?>" class="btn btn-sm btn-danger btn-confirm-delete">
              <i class="bi bi-trash3-fill"></i>
            </a>
          </td>
          <?php endif; ?>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="<?= $role==='admin'?6:5 ?>" style="text-align:center;padding:40px;">
          <div class="empty-icon">📋</div><p style="color:#94a3b8;">No orders found.</p>
        </td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
document.getElementById('srch').addEventListener('keyup', function(){
  const v = this.value.toLowerCase();
  document.querySelectorAll('#ordersTable tbody tr').forEach(tr => {
    tr.style.display = tr.innerText.toLowerCase().includes(v) ? '' : 'none';
  });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
