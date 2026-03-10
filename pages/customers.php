<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }
$role = $_SESSION['role'];
if (!in_array($role, ['admin','manager'])) { header("Location: dashboard.php"); exit; }

$page_title = 'Customers';
$base_path  = '../';
$can_edit   = ($role === 'admin');

// Handle delete (admin only)
if ($can_edit && isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $conn->query("DELETE FROM customer WHERE customer_id=$did");
    header("Location: customers.php?msg=deleted"); exit;
}

// Handle add/edit form submit (admin only)
if ($can_edit && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cid     = intval($_POST['customer_id'] ?? 0);
    $name    = trim($_POST['name']    ?? '');
    $phone   = trim($_POST['phone']   ?? '');
    $email   = trim($_POST['email']   ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($cid > 0) {
        $stmt = $conn->prepare("UPDATE customer SET name=?,phone=?,email=?,address=? WHERE customer_id=?");
        $stmt->bind_param("ssssi", $name, $phone, $email, $address, $cid);
    } else {
        $stmt = $conn->prepare("INSERT INTO customer(name,phone,email,address) VALUES(?,?,?,?)");
        $stmt->bind_param("ssss", $name, $phone, $email, $address);
    }
    $stmt->execute();
    header("Location: customers.php?msg=saved"); exit;
}

// Editing?
$edit_cust = ['customer_id'=>'','name'=>'','phone'=>'','email'=>'','address'=>''];
if ($can_edit && isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $res = $conn->query("SELECT * FROM customer WHERE customer_id=$eid");
    if ($res && $res->num_rows === 1) $edit_cust = $res->fetch_assoc();
}

$customers = $conn->query("SELECT * FROM customer ORDER BY customer_id DESC");

require_once __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-people-fill" style="color:#3b82f6;"></i> Customers</h1>
    <div class="breadcrumb-sub">Manage customer records</div>
  </div>
  <?php if ($can_edit): ?>
  <button class="btn btn-primary" onclick="document.getElementById('customerFormCard').style.display='block'; this.style.display='none';">
    <i class="bi bi-plus-circle-fill"></i> Add Customer
  </button>
  <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert <?= $_GET['msg']==='deleted'?'alert-warning':'alert-success' ?>" style="margin-bottom:16px;">
    <?= $_GET['msg']==='deleted' ? '🗑️ Customer deleted.' : '✅ Customer saved.' ?>
  </div>
<?php endif; ?>

<!-- Add/Edit Form (Admin only) -->
<?php if ($can_edit): ?>
<div id="customerFormCard" class="card-custom" style="max-width:600px; margin-bottom:24px; <?= $edit_cust['customer_id'] ? '' : 'display:none;' ?>">
  <h5 style="font-weight:700; margin-bottom:16px;"><?= $edit_cust['customer_id'] ? '✏️ Edit Customer' : '➕ Add Customer' ?></h5>
  <form method="POST">
    <input type="hidden" name="customer_id" value="<?= $edit_cust['customer_id'] ?>">
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($edit_cust['name']) ?>" required placeholder="John Doe">
      </div>
      <div class="form-group">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($edit_cust['phone'] ?? '') ?>" placeholder="+1 555-0100">
      </div>
      <div class="form-group">
        <label class="form-label">Email (used as login username)</label>
        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($edit_cust['email'] ?? '') ?>" placeholder="john@example.com">
      </div>
      <div class="form-group">
        <label class="form-label">Address</label>
        <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($edit_cust['address'] ?? '') ?>" placeholder="123 Main St">
      </div>
    </div>
    <div style="display:flex; gap:10px; margin-top:6px;">
      <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle-fill"></i> Save</button>
      <a href="customers.php" class="btn btn-secondary">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="table-wrapper">
  <div class="table-toolbar">
    <span class="table-title">All Customers</span>
    <input type="text" id="srch" class="form-control" placeholder="🔍 Search…" style="max-width:220px; padding:7px 12px;">
  </div>
  <table class="data-table" id="custTable">
    <thead>
      <tr>
        <th>#</th><th>Name</th><th>Phone</th><th>Email</th><th>Address</th>
        <?php if ($can_edit): ?><th>Actions</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php if ($customers && $customers->num_rows > 0):
            while ($c = $customers->fetch_assoc()): ?>
        <tr>
          <td><?= $c['customer_id'] ?></td>
          <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
          <td><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
          <td><?= htmlspecialchars($c['email'] ?? '—') ?></td>
          <td><?= htmlspecialchars($c['address'] ?? '—') ?></td>
          <?php if ($can_edit): ?>
          <td>
            <a href="customers.php?edit=<?= $c['customer_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil-fill"></i></a>
            <a href="customers.php?delete=<?= $c['customer_id'] ?>" class="btn btn-sm btn-danger btn-confirm-delete"><i class="bi bi-trash3-fill"></i></a>
          </td>
          <?php endif; ?>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="<?= $can_edit?6:5 ?>" style="text-align:center;padding:40px;">
          <div class="empty-icon">👥</div><p style="color:#94a3b8;">No customers found.</p>
        </td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
document.getElementById('srch').addEventListener('keyup', function(){
  const v = this.value.toLowerCase();
  document.querySelectorAll('#custTable tbody tr').forEach(tr=>{tr.style.display=tr.innerText.toLowerCase().includes(v)?'':'none';});
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
