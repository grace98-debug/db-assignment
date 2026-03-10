<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }

$role       = $_SESSION['role'];
$page_title = 'Products';
$base_path  = '../';

$can_edit   = in_array($role, ['admin', 'manager']);

// ── Handle Delete (admin/manager only) ──────────────────
if ($can_edit && isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $conn->query("DELETE FROM product WHERE product_id = $del_id");
    header("Location: products.php?msg=deleted"); exit;
}

// ── Fetch all products with category + supplier ──────────
$products = $conn->query("
    SELECT p.product_id, p.name, p.price, p.stock,
           c.name AS category, s.name AS supplier
    FROM product p
    LEFT JOIN category  c ON c.category_id = p.category_id
    LEFT JOIN supplier  s ON s.supplier_id  = p.supplier_id
    ORDER BY p.product_id ASC
");

require_once __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="bi bi-box-seam-fill" style="color:#3b82f6;"></i> Products</h1>
    <div class="breadcrumb-sub">Browse and manage the product catalogue</div>
  </div>
  <?php if ($can_edit): ?>
  <a href="product_form.php" class="btn btn-primary">
    <i class="bi bi-plus-circle-fill"></i> Add Product
  </a>
  <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert <?= $_GET['msg']==='deleted' ? 'alert-warning' : 'alert-success' ?>" style="margin-bottom:16px;">
    <?= $_GET['msg'] === 'deleted' ? '🗑️ Product deleted.' : '✅ Product saved successfully.' ?>
  </div>
<?php endif; ?>

<div class="table-wrapper">
  <div class="table-toolbar">
    <span class="table-title">All Products</span>
    <input type="text" id="searchInput" class="form-control" placeholder="🔍 Search products…"
           style="max-width:240px; padding: 7px 12px;">
  </div>
  <table class="data-table" id="productsTable">
    <thead>
      <tr>
        <th>#</th>
        <th>Product Name</th>
        <th>Price</th>
        <th>Stock</th>
        <th>Category</th>
        <th>Supplier</th>
        <?php if ($can_edit): ?><th>Actions</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php if ($products && $products->num_rows > 0):
            while ($p = $products->fetch_assoc()): ?>
        <tr>
          <td><?= $p['product_id'] ?></td>
          <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
          <td>$<?= number_format($p['price'], 2) ?></td>
          <td>
            <?php if ((int)$p['stock'] < 10): ?>
              <span class="low-stock"><i class="bi bi-exclamation-triangle-fill"></i> <?= $p['stock'] ?></span>
            <?php else: ?>
              <?= $p['stock'] ?>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($p['category'] ?? '—') ?></td>
          <td><?= htmlspecialchars($p['supplier'] ?? '—') ?></td>
          <?php if ($can_edit): ?>
          <td>
            <a href="product_form.php?id=<?= $p['product_id'] ?>" class="btn btn-sm btn-warning">
              <i class="bi bi-pencil-fill"></i> Edit
            </a>
            <a href="products.php?delete=<?= $p['product_id'] ?>"
               class="btn btn-sm btn-danger btn-confirm-delete">
              <i class="bi bi-trash3-fill"></i> Delete
            </a>
          </td>
          <?php endif; ?>
        </tr>
      <?php endwhile; else: ?>
        <tr>
          <td colspan="<?= $can_edit ? 7 : 6 ?>" style="text-align:center; padding:40px;">
            <div class="empty-icon">📦</div>
            <p style="color:#94a3b8;">No products found.</p>
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
document.getElementById('searchInput').addEventListener('keyup', function() {
  const val = this.value.toLowerCase();
  document.querySelectorAll('#productsTable tbody tr').forEach(function(tr) {
    tr.style.display = tr.innerText.toLowerCase().includes(val) ? '' : 'none';
  });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
