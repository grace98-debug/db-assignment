<?php
include "session.php";
include "db.php";

$id = $_POST['id'];
$name = $_POST['name'];
$price = $_POST['price'];
$stock = $_POST['stock'];

$sql = "UPDATE product
SET name='$name', price='$price', stock='$stock'
WHERE product_id=$id";

mysqli_query($conn,$sql);

header("Location:index.php");

?>