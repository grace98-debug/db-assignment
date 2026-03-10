<!DOCTYPE html>
<html>

<head>

<title>Add Product</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body>

<div class="container mt-5">

<h2>Add Product</h2>

<form action="insert.php" method="POST">

<div class="mb-3">

<label>Name</label>

<input type="text" name="name" class="form-control">

</div>

<div class="mb-3">

<label>Price</label>

<input type="number" step="0.01" name="price" class="form-control">

</div>

<div class="mb-3">

<label>Stock</label>

<input type="number" name="stock" class="form-control">

</div>

<button type="submit" class="btn btn-primary">Save</button>

</form>

</div>

</body>
</html>