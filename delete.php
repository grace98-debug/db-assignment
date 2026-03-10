<?php
include "session.php";
include "db.php";

$id = $_GET['id'];

$sql = "DELETE FROM product WHERE product_id=$id";

mysqli_query($conn,$sql);

header("Location:index.php");

?>