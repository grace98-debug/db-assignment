<?php
include "session.php";
include "db.php";

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

if(isset($_POST['save'])){

    $name  = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];

    $image = $_FILES['image']['name'];
$tmp   = $_FILES['image']['tmp_name'];

move_uploaded_file($tmp, "images/".$image);


    $sql = "INSERT INTO product (name, price, stock) 
            VALUES ('$name','$price','$stock')";

    if(mysqli_query($conn,$sql)){
        echo "<div style='color:green;'>Product added successfully!</div>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Add Product</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

<div class="card p-4 shadow">

<h3>Add Product</h3>

<form method="POST" enctype="multipart/form-data">
    <form method="POST" enctype="multipart/form-data">

<div class="mb-3">
<label>Product Name</label>
<input type="text" name="name" class="form-control" required>
</div>

<div class="mb-3">
<label>Price</label>
<input type="number" step="0.01" name="price" class="form-control" required>
</div>

<div class="mb-3">
<label>Stock</label>
<input type="number" name="stock" class="form-control" required>
</div>

<div class="mb-3">
<label>Product Image</label>
<input type="file" name="image" class="form-control" required>
</div>

<button type="submit" name="save" class="btn btn-success">
Add Product
</button>

</form>

<div class="mb-3">
<label>Product Name</label>
<input type="text" name="name" class="form-control" required>
</div>

<div class="mb-3">
<label>Price</label>
<input type="number" step="0.01" name="price" class="form-control" required>
</div>

<div class="mb-3">
<label>Stock</label>
<input type="number" name="stock" class="form-control" required>
</div>

<button type="submit" name="save" class="btn btn-success">
Add Product
</button>

</form>

<br>

<a href="index.php" class="btn btn-secondary">Back</a>

</div>

</div>

</body>
</html>
