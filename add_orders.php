<?php
include "session.php";
include "db.php";
if(!isset($_SESSION['user'])) header("Location: login.php");

$products = mysqli_query($conn,"SELECT * FROM product WHERE stock>0 ORDER BY name ASC");
$message = "";
if(isset($_POST['order'])){
    $product_id = intval($_POST['product_id']);
    $quantity   = intval($_POST['quantity']);

    $p = mysqli_fetch_assoc(mysqli_query($conn,"SELECT stock, price FROM product WHERE product_id='$product_id'"));

    if($quantity <= 0 || $quantity > $p['stock']){
        $message = "Invalid quantity! Available stock: ".$p['stock'];
    } else {
        $date = date("Y-m-d");
        mysqli_query($conn,"INSERT INTO orders(product_id,quantity,order_date) VALUES('$product_id','$quantity','$date')");
        $new_stock = $p['stock'] - $quantity;
        mysqli_query($conn,"UPDATE product SET stock='$new_stock' WHERE product_id='$product_id'");
        header("Location: orders.php"); exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Order - ShopSystem</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <div class="card p-4 shadow">
        <h3>Add New Order</h3>
        <?php if($message!="") echo "<div class='alert alert-danger'>$message</div>"; ?>
        <form method="POST">
            <select name="product_id" class="form-control mb-2" required>
                <option value="">-- Choose Product --</option>
                <?php while($p=mysqli_fetch_assoc($products)): ?>
                    <option value="<?= $p['product_id'] ?>"><?= $p['name'] ?> - $<?= number_format($p['price'],2) ?> (Stock: <?= $p['stock'] ?>)</option>
                <?php endwhile; ?>
            </select>
            <input type="number" name="quantity" class="form-control mb-2" placeholder="Quantity" min="1" required>
            <button type="submit" name="order" class="btn btn-success w-100">Add Order</button>
        </form>
        <a href="orders.php" class="btn btn-secondary mt-2">Back</a>
    </div>
</div>
</body>
</html>