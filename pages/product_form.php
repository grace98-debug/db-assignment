<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }
$role = $_SESSION['role'];
if (!in_array($role, ['admin', 'manager'])) { header("Location: dashboard.php"); exit; }

$page_title = 'Add / Edit Product';
$base_path  = '../';
$error = '';
$product = ['product_id'=>'','name'=>'','price'=>'','stock'=>'','category_id'=>'','supplier_id'=>''];

// Fetch categories and suppliers for dropdowns
$categories = $conn->query("SELECT * FROM category ORDER BY name");
$suppliers  = $conn->query("SELECT * FROM supplier ORDER BY name");

// Editing existing?
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $res = $conn->query("SELECT * FROM product WHERE product_id = $id");
    if ($res && $res->num_rows === 1) {
        $product = $res->fetch_assoc();
    }
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $price       = floatval($_POST['price'] ?? 0);
    $stock       = intval($_POST['stock']  ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $supplier_id = intval($_POST['supplier_id']  ?? 0) ?: null;
    $pid         = intval($_POST['product_id']   ?? 0);

    if ($name === '') {
        $error = 'Product name is required.';
    } elseif ($price <= 0) {
        $error = 'Price must be greater than 0.';
    } elseif ($stock < 0) {
        $error = 'Stock cannot be negative.';
    } else {
        if ($pid > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE product SET name=?, price=?, stock=?, category_id=?, supplier_id=? WHERE product_id=?");
            $stmt->bind_param("sdiiii", $name, $price, $stock, $category_id, $supplier_id, $pid);
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO product(name, price, stock, category_id, supplier_id) VALUES(?,?,?,?,?)");
            $stmt->bind_param("sdiii", $name, $price, $stock, $category_id, $supplier_id);
        }
        if ($stmt->execute()) {
            header("Location: products.php?msg=saved"); exit;
        } else {
            $error = 'Database error: ' . $stmt->error;
        }
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1><?= $product['product_id'] ? '✏️ Edit Product' : '➕ Add New Product' ?></h1>
    <div class="breadcrumb-sub">
      <a href="products.php" style="color:#3b82f6; text-decoration:none;">Products</a> /
      <?= $product['product_id'] ? 'Edit #' . $product['product_id'] : 'New' ?>
    </div>
  </div>
  <a href="products.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<div class="card-custom" style="max-width: 600px;">
  <?php if ($error): ?>
    <div class="alert alert-danger" style="margin-bottom:16px;"><i class="bi bi-x-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">

    <div class="form-group">
      <label class="form-label" for="name">Product Name *</label>
      <input type="text" id="name" name="name" class="form-control"
             value="<?= htmlspecialchars($product['name']) ?>" required placeholder="e.g. Wireless Mouse">
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
      <div class="form-group">
        <label class="form-label" for="price">Price ($) *</label>
        <input type="number" id="price" name="price" class="form-control" step="0.01" min="0.01"
               value="<?= $product['price'] ?>" required placeholder="0.00">
      </div>
      <div class="form-group">
        <label class="form-label" for="stock">Stock Qty *</label>
        <input type="number" id="stock" name="stock" class="form-control" min="0"
               value="<?= $product['stock'] ?>" required placeholder="0">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" for="category_id">Category</label>
      <select id="category_id" name="category_id" class="form-control">
        <option value="">— None —</option>
        <?php $categories->data_seek(0); while ($c = $categories->fetch_assoc()): ?>
          <option value="<?= $c['category_id'] ?>"
            <?= $c['category_id'] == $product['category_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label" for="supplier_id">Supplier</label>
      <select id="supplier_id" name="supplier_id" class="form-control">
        <option value="">— None —</option>
        <?php $suppliers->data_seek(0); while ($s = $suppliers->fetch_assoc()): ?>
          <option value="<?= $s['supplier_id'] ?>"
            <?= $s['supplier_id'] == $product['supplier_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($s['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <div style="display:flex; gap:10px; margin-top:8px;">
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-circle-fill"></i>
        <?= $product['product_id'] ? 'Update Product' : 'Save Product' ?>
      </button>
      <a href="products.php" class="btn btn-secondary">Cancel</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
