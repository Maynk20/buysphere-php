<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['adminusername']) && empty($_COOKIE['adminusername'])) {
  header("Location: loginadmin.php");
  exit;
}

require_once dirname(__DIR__) . "/config/db.php";
$msg = '';

$mtype = '';

$uploadDir = dirname(__DIR__) . "/uploads/";
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $iname  = trim($_POST['itemname']  ?? '');
  $iprice = floatval($_POST['itemprice'] ?? 0);
  $imsg   = trim($_POST['itemmsg']   ?? '');
  $imgName = '';
  if (isset($_FILES['img']) && $_FILES['img']['error'] === UPLOAD_ERR_OK) {
    $imgName = time() . '_' . basename($_FILES['img']['name']);
    move_uploaded_file($_FILES['img']['tmp_name'], $uploadDir . $imgName);
  }
  $icode = rand(1000, 10000);
  try {
    if (mysqli_execute_query(
      $conn,
      "INSERT INTO items (iname,iprice,imsg,img,icode) VALUES (?,?,?,?,?)",
      [$iname, $iprice, $imsg, $imgName, $icode]
    )) {
      $msg = "Product <strong>$iname</strong> added! <a href='irecord.php'>View inventory →</a>";
      $mtype = 'success';
    } else {
      $msg = 'Failed to add product.';
      $mtype = 'danger';
    }
  } catch (mysqli_sql_exception) {
    $msg = 'A database error occurred.';
    $mtype = 'danger';
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Product — BuySphere</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include '../includes/header.php'; ?>

  <div class="page-center">
    <div class="form-wrap" style="max-width:520px;">
      <div class="form-icon"><i class="bi bi-box-seam"></i></div>
      <h2>Add New Product</h2>
      <p>Fill in the details below to publish a product in the store.</p>

      <?php if ($msg): ?>
        <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
          <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
          <div><?= $msg ?></div>
        </div>
      <?php endif; ?>

      <form action="itemreg.php" method="post" enctype="multipart/form-data" style="margin-top:24px;">
        <div class="form-group">
          <label for="iname"><i class="bi bi-tag"></i> Product Name</label>
          <input type="text" id="iname" name="itemname" placeholder="e.g. Wireless Headphones" required>
        </div>
        <div class="form-group">
          <label for="iprice"><i class="bi bi-currency-rupee"></i> Price (INR)</label>
          <input type="number" id="iprice" name="itemprice" placeholder="0.00" step="0.01" min="0" required>
        </div>
        <div class="form-group">
          <label for="imsg"><i class="bi bi-card-text"></i>Description</label>
          <textarea id="imsg" name="itemmsg" placeholder="Describe the product…" required></textarea>
        </div>
        <div class="form-group">
          <label for="img"><i class="bi bi-image"></i> Product Image</label>
          <input type="file" id="img" name="img" accept="image/*">
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:6px;">
          <i class="bi bi-plus-circle"></i> Add Product
        </button>
      </form>

      <div class="form-footer-link" style="margin-top:16px;">
        <a href="irecord.php">← Back to inventory</a>
      </div>
    </div>
  </div>

  <?php include '../includes/footer.php'; ?>
</body>

</html>