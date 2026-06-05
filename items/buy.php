<?php
require_once dirname(__DIR__) . "/config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username']) && empty($_SESSION['adminusername'])) {
  header('Location: ../auth/login.php');
  exit;
}
$id  = intval($_GET['id'] ?? 0);
$row = null;
if ($id > 0) {
  try {
    $res = mysqli_execute_query($conn, "SELECT * FROM items WHERE iid=?", [$id]);
    $row = mysqli_fetch_assoc($res);
  } catch (mysqli_sql_exception) {
  }
}
if (!$row) {
  header('Location: ../index.php');
  exit;
}

$price = floatval($row['iprice']);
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
        <p>Review item and place your order below.</p>
      </div>
      <a href="../index.php" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back
      </a>
    </div>

    <div class="purchase-layout">
      <!-- Left: Product Info -->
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
                <td>Unit Price</td>
                <td><strong style="color:var(--indigo);">₹ <?= number_format($price, 2) ?></strong></td>
              </tr>
              <tr>
                <td>Description</td>
                <td style="color:var(--text-2);font-size:.875rem;"><?= htmlspecialchars($row['imsg']) ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Right: Order Box -->
      <div class="order-box">
        <h3>Order Summary</h3>

        <form action="cart.php" method="post">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="id" value="<?= htmlspecialchars($row['iid']) ?>">
          <input type="hidden" name="qty" id="form-qty" value="1">

          <div class="price-tag">
            Unit price: <span>₹ <?= number_format($price, 2) ?></span>
          </div>

          <div class="counter">
            <label>Qty</label>
            <button type="button" class="counter-btn" onclick="updateCount(-1)">−</button>
            <div class="counter-display" id="count">1</div>
            <button type="button" class="counter-btn" onclick="updateCount(1)">+</button>
          </div>

          <div class="total-row">
            <span class="label">Total</span>
            <span class="amount" id="total-price"><?= number_format($price, 2) ?></span>
          </div>

          <button type="submit" class="btn btn-primary btn-full btn-lg">
            <i class="bi bi-cart-plus"></i> Add to Cart & Checkout
          </button>
        </form>

        <p class="text-muted" style="margin-top:14px;text-align:center;font-size:.8rem;">
          <i class="bi bi-lock-fill"></i> Secure checkout
        </p>
      </div>
    </div>
  </div>

  <script>
    const unit = <?= $price ?>;

    function updateCount(delta) {
      var el = document.getElementById('count');
      var formQty = document.getElementById('form-qty');
      var n = Math.max(1, parseInt(el.textContent) + delta);
      el.textContent = n;
      formQty.value = n;
      document.getElementById('total-price').textContent = (n * unit).toFixed(2);
    }
  </script>

  <?php include '../includes/footer.php'; ?>
</body>

</html>