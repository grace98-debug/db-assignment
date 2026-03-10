<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/session.php';

// Already logged in? Redirect
if (isset($_SESSION['user_id'])) {
    header("Location: pages/dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare("SELECT user_id, username, full_name, role, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            // Plain-text password check (as per DB schema — password stored as phone number for customers)
            if ($password === $user['password']) {
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];
                header("Location: pages/dashboard.php");
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Invalid username or password.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — ShopSystem</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    .role-hint { font-size: 11.5px; color: #94a3b8; margin-top: 18px; text-align: center; line-height: 1.8; }
    .role-badge-row { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; margin-top: 8px; }
  </style>
</head>
<body>
<div class="login-page">
  <div class="login-box">

    <div class="login-logo">🛒</div>
    <h2>Welcome Back</h2>
    <p class="sub">Sign in to your ShopSystem account</p>

    <?php if ($error): ?>
      <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form-group">
        <label class="form-label" for="username">
          <i class="bi bi-person-fill"></i> Username
        </label>
        <input
          type="text"
          id="username"
          name="username"
          class="form-control"
          placeholder="Enter your username"
          value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
          required
          autofocus
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="password">
          <i class="bi bi-lock-fill"></i> Password
        </label>
        <div style="position:relative;">
          <input
            type="password"
            id="password"
            name="password"
            class="form-control"
            placeholder="Enter your password"
            required
            style="padding-right: 42px;"
          >
          <button type="button" id="togglePwd"
            style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#94a3b8;font-size:16px;">
            <i class="bi bi-eye-fill" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%; justify-content: center; padding: 11px;">
        <i class="bi bi-box-arrow-in-right"></i> Sign In
      </button>
    </form>

    <div class="role-hint">
      <div>System supports 4 roles</div>
      <div class="role-badge-row">
        <span class="badge badge-admin">Admin</span>
        <span class="badge badge-manager">Manager</span>
        <span class="badge badge-cashier">Cashier</span>
        <span class="badge badge-customer">Customer</span>
      </div>
    </div>
  </div>
</div>

<script>
  const toggleBtn = document.getElementById('togglePwd');
  const pwdInput  = document.getElementById('password');
  const eyeIcon   = document.getElementById('eyeIcon');
  toggleBtn.addEventListener('click', function() {
    if (pwdInput.type === 'password') {
      pwdInput.type = 'text';
      eyeIcon.className = 'bi bi-eye-slash-fill';
    } else {
      pwdInput.type = 'password';
      eyeIcon.className = 'bi bi-eye-fill';
    }
  });
</script>
</body>
</html>
