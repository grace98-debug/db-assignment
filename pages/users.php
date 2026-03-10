<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }
$role = $_SESSION['role'];
if ($role !== 'admin') { header("Location: dashboard.php"); exit; }

$page_title = 'Users';
$base_path  = '../';
$error = '';

// Handle delete
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    if ($did !== (int)$_SESSION['user_id']) {  // Prevent self-delete
        $conn->query("DELETE FROM users WHERE user_id=$did");
        header("Location: users.php?msg=deleted"); exit;
    }
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid      = intval($_POST['user_id']   ?? 0);
    $username = trim($_POST['username']    ?? '');
    $fullname = trim($_POST['full_name']   ?? '');
    $urole    = trim($_POST['role']        ?? 'cashier');
    $password = trim($_POST['password']    ?? '');

    if ($username === '' || $fullname === '') {
        $error = 'Username and full name are required.';
    } else {
        if ($uid > 0) {
            // Update (password optional)
            if ($password !== '') {
                $stmt = $conn->prepare("UPDATE users SET username=?,full_name=?,role=?,password=? WHERE user_id=?");
                $stmt->bind_param("ssssi", $username, $fullname, $urole, $password, $uid);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username=?,full_name=?,role=? WHERE user_id=?");
                $stmt->bind_param("sssi", $username, $fullname, $urole, $uid);
            }
        } else {
            if ($password === '') { $error = 'Password is required for new users.'; goto skip_save; }
            $stmt = $conn->prepare("INSERT INTO users(username,full_name,role,password) VALUES(?,?,?,?)");
            $stmt->bind_param("ssss", $username, $fullname, $urole, $password);
        }
        if (!$error) {
            $stmt->execute();
            if ($stmt->error) $error = 'Error: ' . $stmt->error;
            else { header("Location: users.php?msg=saved"); exit; }
        }
        skip_save:;
    }
}

// Editing?
$edit = ['user_id'=>'','username'=>'','full_name'=>'','role'=>'cashier'];
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $res = $conn->query("SELECT user_id, username, full_name, role FROM users WHERE user_id=$eid");
    if ($res && $res->num_rows===1) $edit = $res->fetch_assoc();
}

$users = $conn->query("SELECT user_id, username, full_name, role, created_at FROM users ORDER BY user_id DESC");

require_once __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-shield-lock-fill" style="color:#3b82f6;"></i> User Management</h1>
    <div class="breadcrumb-sub">Manage system users and roles</div>
  </div>
  <button class="btn btn-primary" id="showFormBtn" onclick="document.getElementById('userFormCard').style.display='block'; this.style.display='none';">
    <i class="bi bi-plus-circle-fill"></i> Add User
  </button>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger" style="margin-bottom:16px;"><i class="bi bi-x-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($_GET['msg'])): ?>
  <div class="alert <?= $_GET['msg']==='deleted'?'alert-warning':'alert-success' ?>" style="margin-bottom:16px;">
    <?= $_GET['msg']==='deleted' ? '🗑️ User deleted.' : '✅ User saved successfully.' ?>
  </div>
<?php endif; ?>

<div id="userFormCard" class="card-custom" style="max-width:600px; margin-bottom:24px; <?= $edit['user_id'] || $error ? '' : 'display:none;' ?>">
  <h5 style="font-weight:700; margin-bottom:16px;"><?= $edit['user_id'] ? '✏️ Edit User' : '➕ New User' ?></h5>
  <form method="POST">
    <input type="hidden" name="user_id" value="<?= $edit['user_id'] ?>">
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
      <div class="form-group">
        <label class="form-label">Username *</label>
        <input type="text" name="username" class="form-control"
               value="<?= htmlspecialchars($edit['username']) ?>" required placeholder="e.g. john123">
      </div>
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="full_name" class="form-control"
               value="<?= htmlspecialchars($edit['full_name']) ?>" required placeholder="John Doe">
      </div>
      <div class="form-group">
        <label class="form-label">Role *</label>
        <select name="role" class="form-control">
          <?php foreach(['admin','manager','cashier','customer'] as $r): ?>
            <option value="<?= $r ?>" <?= $edit['role']===$r?'selected':'' ?>><?= ucfirst($r) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Password <?= $edit['user_id'] ? '(leave blank to keep)' : '*' ?></label>
        <input type="text" name="password" class="form-control" placeholder="<?= $edit['user_id'] ? 'Unchanged if blank' : 'Set password' ?>">
      </div>
    </div>
    <div style="display:flex; gap:10px; margin-top:6px;">
      <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle-fill"></i> Save User</button>
      <a href="users.php" class="btn btn-secondary">Cancel</a>
    </div>
  </form>
</div>

<div class="table-wrapper">
  <div class="table-toolbar">
    <span class="table-title">All Users</span>
    <input type="text" id="srch" class="form-control" placeholder="🔍 Search…" style="max-width:220px; padding:7px 12px;">
  </div>
  <table class="data-table" id="usersTable">
    <thead>
      <tr><th>#</th><th>Username</th><th>Full Name</th><th>Role</th><th>Created</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if ($users && $users->num_rows > 0):
            while ($u = $users->fetch_assoc()):
              $rbadge = ['admin'=>'admin','manager'=>'manager','cashier'=>'cashier','customer'=>'customer'][$u['role']] ?? 'secondary';
      ?>
        <tr>
          <td><?= $u['user_id'] ?></td>
          <td><code style="font-size:12px; background:#f1f5f9; padding:2px 6px; border-radius:4px;"><?= htmlspecialchars($u['username']) ?></code></td>
          <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
          <td><span class="badge badge-<?= $rbadge ?>"><?= ucfirst($u['role']) ?></span></td>
          <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
          <td>
            <a href="users.php?edit=<?= $u['user_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil-fill"></i> Edit</a>
            <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
            <a href="users.php?delete=<?= $u['user_id'] ?>" class="btn btn-sm btn-danger btn-confirm-delete"><i class="bi bi-trash3-fill"></i></a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="6" style="text-align:center;padding:40px;">
          <div class="empty-icon">👤</div><p style="color:#94a3b8;">No users found.</p>
        </td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
document.getElementById('srch').addEventListener('keyup', function(){
  const v = this.value.toLowerCase();
  document.querySelectorAll('#usersTable tbody tr').forEach(tr=>{tr.style.display=tr.innerText.toLowerCase().includes(v)?'':'none';});
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
