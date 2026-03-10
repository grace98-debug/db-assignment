<?php
include "session.php";
include "db.php";
if(!isset($_SESSION['user'])) header("Location: login.php");

$orders = mysqli_query($conn,"SELECT o.order_id, p.name, o.quantity, p.price, o.order_date 
                             FROM orders o 
                             JOIN product p ON o.product_id=p.product_id 
                             ORDER BY o.order_id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Orders - ShopSystem</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h2>Orders</h2>
    <a href="add_order.php" class="btn btn-success mb-2">Add Order</a>
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr><th>ID</th><th>Product</th><th>Quantity</th><th>Price</th><th>Total</th><th>Date</th></tr>
        </thead>
        <tbody>
            <?php while($o = mysqli_fetch_assoc($orders)): ?>
            <tr>
                <td><?= $o['order_id'] ?></td>
                <td><?= $o['name'] ?></td>
                <td><?= $o['quantity'] ?></td>
                <td>$<?= number_format($o['price'],2) ?></td>
                <td>$<?= number_format($o['quantity'] * $o['price'],2) ?></td>
                <td><?= $o['order_date'] ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
</div>
</body>
</html>