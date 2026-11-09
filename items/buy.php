<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

init_session();

$id = intval($_GET['id'] ?? 0);
$row = null;

if ($id > 0) {
    $stmt = $conn->prepare("
        SELECT i.*, c.category_name 
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id 
        WHERE i.iid = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
}

if (!$row) {
    header('Location: ../index.php');
    exit;
}

$price = floatval($row['iprice']);
$stock = isset($row['stock']) ? intval($row['stock']) : 50;
$dbImg = $row['img'] ?? '';

if (filter_var($dbImg, FILTER_VALIDATE_URL)) {
    $imgSrc = htmlspecialchars($dbImg);
} else {
    $imgSrc = !empty($dbImg) && file_exists(dirname(__DIR__) . '/uploads/' . $dbImg)
        ? '../uploads/' . htmlspecialchars($dbImg)
        : 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($row['iname']) ?> — BuySphere</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include '../includes/header.php'; ?>

  <div class="container">
    <div class="page-header">
      <div>
        <h1>Product Detail</h1>
        <p>Review item specifications and add to your bag.</p>
      </div>
      <a href="../index.php" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Store
      </a>
    </div>

    <div class="purchase-layout">
      <!-- Left: Product Photo & Specs -->
      <div>
        <div class="purchase-img">
          <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($row['iname']) ?>">
        </div>
        <div class="purchase-details">
          <table>
            <tbody>
              <tr>
                <td>Product</td>
                <td><strong><?= htmlspecialchars($row['iname']) ?></strong></td>
              </tr>
              <tr>
                <td>Category</td>
                <td><span class="chip chip-indigo"><?= htmlspecialchars($row['category_name'] ?? 'General') ?></span></td>
              </tr>
              <tr>
                <td>Unit Price</td>
                <td><strong style="color:var(--indigo); font-size: 1.15rem;">₹ <?= number_format($price, 2) ?></strong></td>
              </tr>
              <tr>
                <td>Availability</td>
                <td>
                  <?php if ($stock > 0): ?>
                    <span class="chip chip-green" style="font-weight:600;"><i class="bi bi-check-circle"></i> In Stock (<?= $stock ?> available)</span>
                  <?php else: ?>
                    <span class="chip chip-red" style="font-weight:600;"><i class="bi bi-x-circle"></i> Out of Stock</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td>Description</td>
                <td style="color:var(--text-2);font-size:.875rem; line-height:1.6;"><?= nl2br(htmlspecialchars($row['imsg'])) ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Right: Purchase Summary Box -->
      <div class="order-box">
        <h3>Order Summary</h3>

        <?php if ($stock > 0): ?>
          <form action="cart.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="id" value="<?= htmlspecialchars($row['iid']) ?>">
            <input type="hidden" name="qty" id="form-qty" value="1">

            <div class="price-tag">
              Unit price: <span>₹ <?= number_format($price, 2) ?></span>
            </div>

            <div class="counter">
              <label>Quantity</label>
              <button type="button" class="counter-btn" onclick="updateCount(-1)">−</button>
              <div class="counter-display" id="count">1</div>
              <button type="button" class="counter-btn" onclick="updateCount(1)">+</button>
            </div>

            <div class="total-row">
              <span class="label">Total Amount</span>
              <span class="amount" id="total-price"><?= number_format($price, 2) ?></span>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg">
              <i class="bi bi-cart-plus"></i> Add to Cart
            </button>
          </form>
        <?php else: ?>
          <div class="alert alert-danger" style="margin-top:16px;">
            <i class="bi bi-exclamation-triangle"></i>
            <div>This product is currently out of stock. Please check back later.</div>
          </div>
          <a href="../index.php" class="btn btn-secondary btn-full" style="margin-top:12px;">Browse Other Items</a>
        <?php endif; ?>

        <p class="text-muted" style="margin-top:16px;text-align:center;font-size:.8rem;">
          <i class="bi bi-shield-check"></i> Genuine Product • Fast Dispatch • Safe Delivery
        </p>
      </div>
    </div>
  </div>

  <script>
    const unitPrice = <?= json_encode($price) ?>;
    const maxStock = <?= json_encode($stock) ?>;

    function updateCount(delta) {
      const el = document.getElementById('count');
      const formQty = document.getElementById('form-qty');
      let n = parseInt(el.textContent, 10) + delta;
      if (n < 1) n = 1;
      if (n > maxStock) n = maxStock;
      el.textContent = n;
      formQty.value = n;
      document.getElementById('total-price').textContent = (n * unitPrice).toFixed(2);
    }
  </script>

  <?php include '../includes/footer.php'; ?>
</body>

</html>
