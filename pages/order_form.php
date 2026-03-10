<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit; }
$role = $_SESSION['role'];
if (!in_array($role, ['admin', 'cashier'])) { header("Location: dashboard.php"); exit; }

$page_title = 'New Order';
$base_path  = '../';
$error = '';

// Fetch products and customers
$products  = $conn->query("SELECT product_id, name, price, stock FROM product WHERE stock > 0 ORDER BY name");
$customers = $conn->query("SELECT customer_id, name FROM customer ORDER BY name");

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $product_ids = $_POST['product_id']  ?? [];
    $quantities  = $_POST['quantity']    ?? [];

    if (empty($product_ids)) {
        $error = 'Please add at least one product to the order.';
    } elseif ($customer_id <= 0) {
        $error = 'Please select a customer.';
    } else {
        // Calculate total
        $total = 0;
        $items = [];
        $valid = true;

        foreach ($product_ids as $i => $pid) {
            $pid = (int)$pid;
            $qty = max(1, (int)($quantities[$i] ?? 1));
            // Get price & check stock
            $pr = $conn->query("SELECT price, stock FROM product WHERE product_id=$pid")->fetch_assoc();
            if (!$pr || $pr['stock'] < $qty) {
                $error = "Insufficient stock for one or more products.";
                $valid = false;
                break;
            }
            $total += $pr['price'] * $qty;
            $items[] = ['product_id'=>$pid, 'qty'=>$qty, 'price'=>$pr['price']];
        }

        if ($valid) {
            $order_date = date('Y-m-d');
            $stmt = $conn->prepare("INSERT INTO orders(customer_id, order_date, total_amount, status) VALUES(?,?,?,'pending')");
            $stmt->bind_param("isd", $customer_id, $order_date, $total);
            $stmt->execute();
            $order_id = $conn->insert_id;

            // Insert order_details + update stock
            foreach ($items as $item) {
                $s2 = $conn->prepare("INSERT INTO order_details(order_id, product_id, quantity, price) VALUES(?,?,?,?)");
                $s2->bind_param("iiid", $order_id, $item['product_id'], $item['qty'], $item['price']);
                $s2->execute();
                // Deduct stock
                $conn->query("UPDATE product SET stock = stock - {$item['qty']} WHERE product_id = {$item['product_id']}");
            }

            header("Location: orders.php?msg=saved"); exit;
        }
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1>➕ Create New Order</h1>
    <div class="breadcrumb-sub">
      <a href="orders.php" style="color:#3b82f6; text-decoration:none;">Orders</a> / New
    </div>
  </div>
  <a href="orders.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<div class="card-custom" style="max-width:720px;">
  <?php if ($error): ?>
    <div class="alert alert-danger" style="margin-bottom:16px;"><i class="bi bi-x-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" id="orderForm">

    <div class="form-group">
      <label class="form-label" for="customer_id">Customer *</label>
      <select id="customer_id" name="customer_id" class="form-control" required>
        <option value="">— Select Customer —</option>
        <?php while ($c = $customers->fetch_assoc()): ?>
          <option value="<?= $c['customer_id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label">Order Items *</label>
      <div id="itemsContainer">
        <div class="order-item" style="display:grid; grid-template-columns:1fr 100px 80px; gap:8px; margin-bottom:8px;">
          <select name="product_id[]" class="form-control product-select" required>
            <option value="">— Select Product —</option>
            <?php $products->data_seek(0); while ($p = $products->fetch_assoc()): ?>
              <option value="<?= $p['product_id'] ?>" data-price="<?= $p['price'] ?>" data-stock="<?= $p['stock'] ?>">
                <?= htmlspecialchars($p['name']) ?> ($<?= number_format($p['price'],2) ?>) — <?= $p['stock'] ?> in stock
              </option>
            <?php endwhile; ?>
          </select>
          <input type="number" name="quantity[]" class="form-control qty-input" value="1" min="1" placeholder="Qty">
          <button type="button" class="btn btn-danger remove-item"><i class="bi bi-trash3-fill"></i></button>
        </div>
      </div>
      <button type="button" id="addItem" class="btn btn-secondary" style="margin-top:6px;">
        <i class="bi bi-plus-circle"></i> Add Item
      </button>
    </div>

    <div class="form-group" style="background:#f8fafc; border-radius:10px; padding:14px;">
      <div style="font-size:13px; color:#64748b;">Estimated Total</div>
      <div id="totalDisplay" style="font-size:24px; font-weight:700; color:#0f172a;">$0.00</div>
    </div>

    <div style="display:flex; gap:10px;">
      <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle-fill"></i> Place Order</button>
      <a href="orders.php" class="btn btn-secondary">Cancel</a>
    </div>
  </form>
</div>

<script>
const productData = {};
<?php $products->data_seek(0); while ($p = $products->fetch_assoc()): ?>
  productData[<?= $p['product_id'] ?>] = { price: <?= $p['price'] ?>, stock: <?= $p['stock'] ?> };
<?php endwhile; ?>

function recalcTotal() {
  let total = 0;
  document.querySelectorAll('.order-item').forEach(function(item) {
    const sel = item.querySelector('.product-select');
    const qty = parseInt(item.querySelector('.qty-input').value) || 0;
    const pid = parseInt(sel.value);
    if (pid && productData[pid]) total += productData[pid].price * qty;
  });
  document.getElementById('totalDisplay').textContent = '$' + total.toFixed(2);
}

document.addEventListener('change', recalcTotal);
document.addEventListener('input', recalcTotal);

document.getElementById('addItem').addEventListener('click', function() {
  const first = document.querySelector('.order-item');
  const clone = first.cloneNode(true);
  clone.querySelector('.product-select').value = '';
  clone.querySelector('.qty-input').value = 1;
  clone.querySelector('.remove-item').addEventListener('click', function() {
    if (document.querySelectorAll('.order-item').length > 1) { clone.remove(); recalcTotal(); }
  });
  document.getElementById('itemsContainer').appendChild(clone);
});

document.querySelectorAll('.remove-item').forEach(function(btn) {
  btn.addEventListener('click', function() {
    if (document.querySelectorAll('.order-item').length > 1) { btn.closest('.order-item').remove(); recalcTotal(); }
  });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
