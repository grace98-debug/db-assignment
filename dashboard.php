<?php

include "session.php";
include "db.php";

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

// Total Products
$res = mysqli_query($conn,"SELECT COUNT(*) AS total FROM product");
$total_products = mysqli_fetch_assoc($res)['total'] ?? 0;

// Total Orders
$res = mysqli_query($conn,"SELECT COUNT(*) AS total FROM orders");
$total_orders = mysqli_fetch_assoc($res)['total'] ?? 0;

// Total Stock
$res = mysqli_query($conn,"SELECT SUM(stock) AS total FROM product");
$total_stock = mysqli_fetch_assoc($res)['total'] ?? 0;

// Total Revenue
$res = mysqli_query($conn,"SELECT SUM(o.quantity * p.price) AS total 
                           FROM orders o 
                           JOIN product p ON o.product_id=p.product_id");
$total_revenue = mysqli_fetch_assoc($res)['total'] ?? 0;

// Orders per Product chart
$chart_data = mysqli_query($conn,"SELECT p.name, SUM(o.quantity) as total_sold 
                                 FROM orders o 
                                 JOIN product p ON o.product_id=p.product_id 
                                 GROUP BY o.product_id");

$product_names = [];
$product_sold  = [];
while($row = mysqli_fetch_assoc($chart_data)){
    $product_names[] = $row['name'];
    $product_sold[] = $row['total_sold'];
}

// Stock Levels chart
$stock_data = mysqli_query($conn,"SELECT name, stock FROM product");
$stock_names = [];
$stock_values = [];
while($row = mysqli_fetch_assoc($stock_data)){
    $stock_names[] = $row['name'];
    $stock_values[] = $row['stock'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard - ShopSystem</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { height: 100vh; background-color: #343a40; color: white; }
        .sidebar a { color: white; text-decoration: none; display: block; padding: 10px; }
        .sidebar a:hover { background-color: #495057; }
        .card { border-radius: 10px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-2 sidebar p-3">
            <h3>ShopSystem</h3>
            <hr class="bg-white">
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php">Products</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
            </ul>
        </div>

        <!-- Main content -->
        <div class="col-md-10 p-4">
            <h2>Welcome, <?= $_SESSION['user'] ?>!</h2>
            
            <!-- Stats Cards -->
            <div class="row mt-4">
                <div class="col-md-3 mb-3">
                    <div class="card p-3 shadow">
                        <h5>Total Products</h5>
                        <h3><?= $total_products ?></h3>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card p-3 shadow">
                        <h5>Total Orders</h5>
                        <h3><?= $total_orders ?></h3>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card p-3 shadow">
                        <h5>Total Stock</h5>
                        <h3><?= $total_stock ?></h3>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card p-3 shadow">
                        <h5>Total Revenue</h5>
                        <h3>$<?= number_format($total_revenue,2) ?></h3>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row mt-4">
                <div class="col-md-6 mb-3">
                    <div class="card p-3 shadow">
                        <h5>Orders per Product</h5>
                        <canvas id="ordersChart"></canvas>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card p-3 shadow">
                        <h5>Stock Levels</h5>
                        <canvas id="stockChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Orders per Product Bar Chart
new Chart(document.getElementById('ordersChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($product_names) ?>,
        datasets: [{
            label: 'Quantity Sold',
            data: <?= json_encode($product_sold) ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.6)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});

// Stock Levels Doughnut Chart
new Chart(document.getElementById('stockChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($stock_names) ?>,
        datasets: [{
            data: <?= json_encode($stock_values) ?>,
            backgroundColor: ['#FF6384','#36A2EB','#FFCE56','#4BC0C0','#9966FF','#FF9F40']
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
</script>
</body>
</html>