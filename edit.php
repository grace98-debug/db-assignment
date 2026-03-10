<?php
include "session.php";
include "db.php";

$id = $_GET['id'];

$result = mysqli_query($conn,"SELECT * FROM product WHERE product_id=$id");

$row = mysqli_fetch_assoc($result);

?>

<form action="update.php" method="POST">

<input type="hidden" name="id" value="<?php echo $row['product_id']; ?>">

<input type="text" name="name" value="<?php echo $row['name']; ?>">

<input type="text" name="price" value="<?php echo $row['price']; ?>">

<input type="text" name="stock" value="<?php echo $row['stock']; ?>">

<button type="submit">Update</button>

</form>