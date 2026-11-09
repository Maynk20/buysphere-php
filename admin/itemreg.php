<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";
require_once dirname(__DIR__) . "/includes/upload.php";

require_admin();

$msg = '';
$mtype = '';

$uploadDir = dirname(__DIR__) . "/uploads/";

// Fetch categories for dropdown
$categories = [];
$catRes = $conn->query("SELECT id, category_name FROM categories ORDER BY category_name ASC");
if ($catRes) {
    while ($c = $catRes->fetch_assoc()) {
        $categories[] = $c;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $msg = 'Invalid security session token. Please try again.';
        $mtype = 'danger';
    } else {
        $iname      = trim($_POST['itemname'] ?? '');
        $iprice     = floatval($_POST['itemprice'] ?? 0);
        $stock      = max(0, intval($_POST['itemstock'] ?? 0));
        $categoryId = intval($_POST['category_id'] ?? 0);
        $imsg       = trim($_POST['itemmsg'] ?? '');

        if (empty($iname) || $iprice <= 0 || empty($imsg)) {
            $msg = 'Please fill in all required fields and provide a valid price.';
            $mtype = 'danger';
        } else {
            $uploadError = null;
            $imgName = '';

            if (isset($_FILES['img']) && $_FILES['img']['error'] !== UPLOAD_ERR_NO_FILE) {
                $imgName = handle_image_upload($_FILES['img'], $uploadDir, $uploadError);
                if ($uploadError) {
                    $msg = $uploadError;
                    $mtype = 'danger';
                }
            }

            if (empty($msg)) {
                $icode = rand(10000, 99999);
                $catParam = $categoryId > 0 ? $categoryId : null;

                $stmt = $conn->prepare("INSERT INTO items (iname, iprice, imsg, img, icode, stock, category_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sdssiii", $iname, $iprice, $imsg, $imgName, $icode, $stock, $catParam);

                if ($stmt->execute()) {
                    $msg = "Product <strong>" . htmlspecialchars($iname) . "</strong> published successfully! <a href='irecord.php'>View inventory →</a>";
                    $mtype = 'success';
                } else {
                    $msg = 'Failed to publish product.';
                    $mtype = 'danger';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Product — BuySphere Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include dirname(__DIR__) . '/includes/header.php'; ?>

  <div class="page-center">
    <div class="form-wrap" style="max-width:560px;">
      <div class="form-icon"><i class="bi bi-box-seam"></i></div>
      <h2>Add New Product</h2>
      <p>Publish a new item to the store catalog with stock and category.</p>

      <?php if ($msg): ?>
        <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
          <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
          <div><?= $msg ?></div>
        </div>
      <?php endif; ?>

      <form action="itemreg.php" method="post" enctype="multipart/form-data" style="margin-top:24px;">
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="iname"><i class="bi bi-tag"></i> Product Name *</label>
          <input type="text" id="iname" name="itemname" placeholder="e.g. Wireless Noise-Cancelling Headphones" required value="<?= htmlspecialchars($_POST['itemname'] ?? '') ?>">
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group">
            <label for="iprice"><i class="bi bi-currency-rupee"></i> Price (INR) *</label>
            <input type="number" id="iprice" name="itemprice" placeholder="2499.00" step="0.01" min="0.01" required value="<?= htmlspecialchars($_POST['itemprice'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="stock"><i class="bi bi-boxes"></i> Initial Stock *</label>
            <input type="number" id="stock" name="itemstock" placeholder="50" min="0" required value="<?= htmlspecialchars($_POST['itemstock'] ?? '50') ?>">
          </div>
        </div>

        <div class="form-group">
          <label for="category"><i class="bi bi-folder2"></i> Category</label>
          <select id="category" name="category_id">
            <option value="">-- Select Category --</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="imsg"><i class="bi bi-card-text"></i> Product Description *</label>
          <textarea id="imsg" name="itemmsg" placeholder="Describe the specifications and features..." required style="min-height:90px;"><?= htmlspecialchars($_POST['itemmsg'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
          <label for="img"><i class="bi bi-image"></i> Product Image (JPG, PNG, WEBP — Max 3MB)</label>
          <input type="file" id="img" name="img" accept="image/jpeg,image/png,image/webp">
        </div>

        <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:6px;">
          <i class="bi bi-plus-circle"></i> Publish Product
        </button>
      </form>

      <div class="form-footer-link" style="margin-top:16px;">
        <a href="irecord.php">← Back to inventory</a>
      </div>
    </div>
  </div>

  <?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>

</html>
