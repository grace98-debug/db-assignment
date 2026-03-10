<?php
// layout/header.php — Top navigation bar
// Variables expected: $page_title (string)
$current_user  = $_SESSION['full_name']  ?? $_SESSION['username'] ?? 'User';
$current_role  = $_SESSION['role']       ?? 'guest';
$avatar_letter = strtoupper(substr($current_user, 0, 1));

// Determine the current script for active sidebar link
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title ?? 'ShopSystem') ?> — ShopSystem</title>
  <link rel="stylesheet" href="<?= $base_path ?? '../' ?>assets/css/style.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>
<div class="app-wrapper">

  <!-- ══ SIDEBAR ══ -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="brand-icon">🛒</div>
      <div>
        <div class="brand-name">ShopSystem</div>
        <div class="brand-sub">Management Portal</div>
      </div>
    </div>

    <ul class="sidebar-nav">
      <li><span class="nav-section-label">Main Menu</span></li>

      <!-- Dashboard — all roles -->
      <li>
        <a href="<?= $base_path ?? '../' ?>pages/dashboard.php"
           class="<?= in_array($current_page, ['dashboard.php']) ? 'active' : '' ?>">
          <span class="nav-icon"><i class="bi bi-grid-fill"></i></span> Dashboard
        </a>
      </li>

      <!-- Products — all roles -->
      <li>
        <a href="<?= $base_path ?? '../' ?>pages/products.php"
           class="<?= $current_page === 'products.php' ? 'active' : '' ?>">
          <span class="nav-icon"><i class="bi bi-box-seam-fill"></i></span> Products
        </a>
      </li>

      <?php if (in_array($current_role, ['admin','manager'])): ?>
      <!-- Suppliers — Admin, Manager -->
      <li>
        <a href="<?= $base_path ?? '../' ?>pages/suppliers.php"
           class="<?= $current_page === 'suppliers.php' ? 'active' : '' ?>">
          <span class="nav-icon"><i class="bi bi-truck-front-fill"></i></span> Suppliers
        </a>
      </li>
      <?php endif; ?>

      <!-- Orders — Admin, Manager, Cashier -->
      <?php if (in_array($current_role, ['admin','manager','cashier'])): ?>
      <li>
        <a href="<?= $base_path ?? '../' ?>pages/orders.php"
           class="<?= $current_page === 'orders.php' ? 'active' : '' ?>">
          <span class="nav-icon"><i class="bi bi-receipt-cutoff"></i></span> Orders
        </a>
      </li>
      <?php endif; ?>

      <!-- My Orders — Customer only -->
      <?php if ($current_role === 'customer'): ?>
      <li>
        <a href="<?= $base_path ?? '../' ?>pages/my_orders.php"
           class="<?= $current_page === 'my_orders.php' ? 'active' : '' ?>">
          <span class="nav-icon"><i class="bi bi-bag-check-fill"></i></span> My Orders
        </a>
      </li>
      <?php endif; ?>

      <!-- Customers — Admin, Manager -->
      <?php if (in_array($current_role, ['admin','manager'])): ?>
      <li>
        <a href="<?= $base_path ?? '../' ?>pages/customers.php"
           class="<?= $current_page === 'customers.php' ? 'active' : '' ?>">
          <span class="nav-icon"><i class="bi bi-people-fill"></i></span> Customers
        </a>
      </li>
      <?php endif; ?>

      <!-- Users — Admin only -->
      <?php if ($current_role === 'admin'): ?>
      <li><span class="nav-section-label">Administration</span></li>
      <li>
        <a href="<?= $base_path ?? '../' ?>pages/users.php"
           class="<?= $current_page === 'users.php' ? 'active' : '' ?>">
          <span class="nav-icon"><i class="bi bi-shield-lock-fill"></i></span> Users
        </a>
      </li>
      <?php endif; ?>
    </ul>

    <div class="sidebar-footer">
      <div class="user-info">
        <div class="user-avatar"><?= $avatar_letter ?></div>
        <div>
          <div class="user-name"><?= htmlspecialchars($current_user) ?></div>
          <div class="user-role"><?= ucfirst($current_role) ?></div>
        </div>
      </div>
    </div>
  </aside>

  <!-- ══ MAIN CONTENT ══ -->
  <div class="main-content">

    <!-- Top Nav -->
    <nav class="topnav">
      <div class="topnav-title"><?= htmlspecialchars($page_title ?? 'ShopSystem') ?></div>
      <div class="topnav-right">
        <span style="font-size:13px; color:#64748b;">
          <i class="bi bi-clock"></i> <?= date('D, d M Y') ?>
        </span>
        <a href="<?= $base_path ?? '../' ?>logout.php" class="btn-logout">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </nav>

    <!-- Page Body starts here -->
    <div class="page-body">
