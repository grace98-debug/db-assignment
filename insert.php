<?php
include "session.php";
include "db.php";

$product_id = $_POST['product_id'];
$quantity = $_POST['quantity'];

$date = date("Y-m-d");

$sql = "INSERT INTO orders(product_id,quantity,order_date)
VALUES('$product_id','$quantity','$date')";

mysqli_query($conn,$sql);

header("Location:orders.php");

?>