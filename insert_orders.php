<?php
include "session.php";
include __DIR__ . "/db.php";

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

$product_id = $_POST['product_id'];
$quantity = $_POST['quantity'];

// Check stock
$product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT stock FROM product WHERE product_id='$product_id'"));

if($quantity > $product['stock']){
    die("Error: Not enough stock available!");
}

// Insert order
$date = date("Y-m-d");
mysqli_query($conn, "INSERT INTO orders (product_id, quantity, order_date) VALUES ('$product_id', '$quantity', '$date')");

// Reduce stock
$new_stock = $product['stock'] - $quantity;
mysqli_query($conn, "UPDATE product SET stock='$new_stock' WHERE product_id='$product_id'");

header("Location: orders.php");
exit;
?>
<?php
session_start();
include __DIR__ . "/db.php";

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

$product_id = $_POST['product_id'];
$quantity   = $_POST['quantity'];

// Check stock
$product_query = mysqli_query($conn, "SELECT stock, name FROM product WHERE product_id='$product_id'");
$product = mysqli_fetch_assoc($product_query);

if(!$product){
    die("Product not found!");
}

if($quantity > $product['stock']){
    die("Error: Not enough stock for {$product['name']}! Current stock: {$product['stock']}");
}

// Insert order
$date = date("Y-m-d");
mysqli_query($conn, "INSERT INTO orders (product_id, quantity, order_date) VALUES ('$product_id','$quantity','$date')");

// Update stock
$new_stock = $product['stock'] - $quantity;
mysqli_query($conn, "UPDATE product SET stock='$new_stock' WHERE product_id='$product_id'");

header("Location: orders.php");
exit;
?>
