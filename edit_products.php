<?php
include "session.php";
include "db.php";
if(!isset($_SESSION['user'])) header("Location: login.php");

$id = intval($_GET['id']);
$res = mysqli_query($conn,"SELECT * FROM product WHERE product_id='$id'");
$product = mysqli_fetch_assoc($res);

$message = "";
if(isset($_POST['update'])){
    $name  = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    if(empty($name) || $price < 0 || $stock < 0){
        $message = "Please enter valid product details!";
    } else {
        $stmt = mysqli_prepare($conn,"UPDATE product SET name=?, price=?, stock=? WHERE product_id=?");
        mysqli_stmt_bind_param($stmt,"sdii",$name,$price,$stock,$id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header("Location: index.php"); exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Product - ShopSystem</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <div class="card p-4 shadow">
        <h3>Edit Product</h3>
        <?php if($message!="") echo "<div class='alert alert-danger'>$message</div>"; ?>
        <form method="POST">
            <input type="text" name="name" class="form-control mb-2" value="<?= htmlspecialchars($product['name']) ?>" required>
            <input type="number" step="0.01" name="price" class="form-control mb-2" value="<?= $product['price'] ?>" required>
            <input type="number" name="stock" class="form-control mb-2" value="<?= $product['stock'] ?>" required>
            <button type="submit" name="update" class="btn btn-success w-100">Update</button>
        </form>
        <a href="index.php" class="btn btn-secondary mt-2">Back</a>
    </div>
</div>
</body>
</html>