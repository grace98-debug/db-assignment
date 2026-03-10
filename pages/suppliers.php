<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }
$role = $_SESSION['role'];
if (!in_array($role, ['admin','manager'])) { header("Location: dashboard.php"); exit; }

$page_title = 'Suppliers';
$base_path  = '../';

// Handle delete
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $conn->query("DELETE FROM supplier WHERE supplier_id=$did");
    header("Location: suppliers.php?msg=deleted"); exit;
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid     = intval($_POST['supplier_id'] ?? 0);
    $name    = trim($_POST['name']    ?? '');
    $phone   = trim($_POST['phone']   ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($sid > 0) {
        $stmt = $conn->prepare("UPDATE supplier SET name=?,phone=?,address=? WHERE supplier_id=?");
        $stmt->bind_param("sssi", $name, $phone, $address, $sid);
    } else {
        $stmt = $conn->prepare("INSERT INTO supplier(name,phone,address) VALUES(?,?,?)");
        $stmt->bind_param("sss", $name, $phone, $address);
    }
    $stmt->execute();
    header("Location: suppliers.php?msg=saved"); exit;
}

// Editing?
$edit = ['supplier_id'=>'','name'=>'','phone'=>'','address'=>''];
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $res = $conn->query("SELECT * FROM supplier WHERE supplier_id=$eid");
    if ($res && $res->num_rows===1) $edit = $res->fetch_assoc();
}

$suppliers = $conn->query("SELECT * FROM supplier ORDER BY supplier_id DESC");

require_once __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-truck-front-fill" style="color:#3b82f6;"></i> Suppliers</h1>
    <div class="breadcrumb-sub">Manage product suppliers</div>
  </div>
  <button class="btn btn-primary" onclick="document.getElementById('supplierForm').style.display='block'; this.style.display='none';">
    <i class="bi bi-plus-circle-fill"></i> Add Supplier
  </button>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert <?= $_GET['msg']==='deleted'?'alert-warning':'alert-success' ?>" style="margin-bottom:16px;">
    <?= $_GET['msg']==='deleted' ? '🗑️ Supplier deleted.' : '✅ Supplier saved.' ?>
  </div>
<?php endif; ?>

<div id="supplierForm" class="card-custom" style="max-width:560px; margin-bottom:24px; <?= $edit['supplier_id'] ? '' : 'display:none;' ?>">
  <h5 style="font-weight:700; margin-bottom:16px;"><?= $edit['supplier_id'] ? '✏️ Edit Supplier' : '➕ New Supplier' ?></h5>
  <form method="POST">
    <input type="hidden" name="supplier_id" value="<?= $edit['supplier_id'] ?>">
    <div class="form-group">
      <label class="form-label">Supplier Name *</label>
      <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($edit['name']) ?>" required placeholder="e.g. ABC Electronics">
    </div>
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
      <div class="form-group">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($edit['phone'] ?? '') ?>" placeholder="+1 555-0100">
      </div>
      <div class="form-group">
        <label class="form-label">Address</label>
        <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($edit['address'] ?? '') ?>" placeholder="Street, City">
      </div>
    </div>
    <div style="display:flex; gap:10px; margin-top:6px;">
      <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle-fill"></i> Save</button>
      <a href="suppliers.php" class="btn btn-secondary">Cancel</a>
    </div>
  </form>
</div>

<div class="table-wrapper">
  <div class="table-toolbar">
    <span class="table-title">All Suppliers</span>
    <input type="text" id="srch" class="form-control" placeholder="🔍 Search…" style="max-width:220px; padding:7px 12px;">
  </div>
  <table class="data-table" id="suppTable">
    <thead>
      <tr><th>#</th><th>Supplier Name</th><th>Phone</th><th>Address</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if ($suppliers && $suppliers->num_rows > 0):
            while ($s = $suppliers->fetch_assoc()): ?>
        <tr>
          <td><?= $s['supplier_id'] ?></td>
          <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
          <td><?= htmlspecialchars($s['phone'] ?? '—') ?></td>
          <td><?= htmlspecialchars($s['address'] ?? '—') ?></td>
          <td>
            <a href="suppliers.php?edit=<?= $s['supplier_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil-fill"></i> Edit</a>
            <a href="suppliers.php?delete=<?= $s['supplier_id'] ?>" class="btn btn-sm btn-danger btn-confirm-delete"><i class="bi bi-trash3-fill"></i> Delete</a>
          </td>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="5" style="text-align:center;padding:40px;">
          <div class="empty-icon">🚚</div><p style="color:#94a3b8;">No suppliers yet.</p>
        </td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
document.getElementById('srch').addEventListener('keyup', function(){
  const v = this.value.toLowerCase();
  document.querySelectorAll('#suppTable tbody tr').forEach(tr=>{tr.style.display=tr.innerText.toLowerCase().includes(v)?'':'none';});
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
