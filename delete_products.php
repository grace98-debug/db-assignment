<?php
include "session.php";
include "db.php";
if(!isset($_SESSION['user'])) header("Location: login.php");

$id = intval($_GET['id']);
mysqli_query($conn,"DELETE FROM product WHERE product_id='$id'");
header("Location: index.php");
exit;