<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";
require_once dirname(__DIR__) . "/includes/upload.php";

require_admin();

$msg = '';
$mtype = '';
$uploadDir = dirname(__DIR__) . "/uploads/";

$id = intval($_GET['id'] ?? $_POST['updateid'] ?? 0);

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
        $uid        = intval($_POST['updateid'] ?? 0);

        if (empty($iname) || $iprice <= 0 || empty($imsg)) {
            $msg = 'Please fill in all required fields and provide a valid price.';
            $mtype = 'danger';
        } else {
            // Check if user uploaded a replacement image
            $newImg = null;
            $uploadError = null;
            if (isset($_FILES['img']) && $_FILES['img']['error'] !== UPLOAD_ERR_NO_FILE) {
                $newImg = handle_image_upload($_FILES['img'], $uploadDir, $uploadError);
                if ($uploadError) {
                    $msg = $uploadError;
                    $mtype = 'danger';
                }
            }

            if (empty($msg)) {
                $catParam = $categoryId > 0 ? $categoryId : null;

                if ($newImg !== null) {
                    $stmt = $conn->prepare("UPDATE items SET iname=?, iprice=?, imsg=?, stock=?, category_id=?, img=? WHERE iid=?");
                    $stmt->bind_param('sdsiisi', $iname, $iprice, $imsg, $stock, $catParam, $newImg, $uid);
                } else {
                    $stmt = $conn->prepare("UPDATE items SET iname=?, iprice=?, imsg=?, stock=?, category_id=? WHERE iid=?");
                    $stmt->bind_param('sdsiii', $iname, $iprice, $imsg, $stock, $catParam, $uid);
                }

                if ($stmt->execute()) {
                    header('Location: irecord.php');
                    exit;
                } else {
                    $msg = 'Failed to update product.';
                    $mtype = 'danger';
                }
            }
        }
    }
}

$row = null;
if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM items WHERE iid = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
}

if (!$row) {
    header('Location: irecord.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Product — BuySphere Admin</title>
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
      <div class="form-icon" style="background:var(--indigo-light);color:var(--indigo);">
        <i class="bi bi-pencil-square"></i>
      </div>
      <h2>Edit Product</h2>
      <p>Update product information for <strong><?= htmlspecialchars($row['iname']) ?></strong>.</p>

      <?php if ($msg): ?>
        <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
          <i class="bi bi-exclamation-triangle"></i>
          <div><?= $msg ?></div>
        </div>
      <?php endif; ?>

      <form action="update.php" method="post" enctype="multipart/form-data" style="margin-top:24px;">
        <?= csrf_field() ?>
        <input type="hidden" name="updateid" value="<?= $row['iid'] ?>">

        <div class="form-group">
          <label for="iname"><i class="bi bi-tag"></i> Product Name *</label>
          <input type="text" id="iname" name="itemname" value="<?= htmlspecialchars($row['iname']) ?>" required>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group">
            <label for="iprice"><i class="bi bi-currency-rupee"></i> Price (INR) *</label>
            <input type="number" id="iprice" name="itemprice" value="<?= htmlspecialchars($row['iprice']) ?>" step="0.01" min="0.01" required>
          </div>
          <div class="form-group">
            <label for="stock"><i class="bi bi-boxes"></i> Stock Level *</label>
            <input type="number" id="stock" name="itemstock" value="<?= htmlspecialchars($row['stock'] ?? 0) ?>" min="0" required>
          </div>
        </div>

        <div class="form-group">
          <label for="category"><i class="bi bi-folder2"></i> Category</label>
          <select id="category" name="category_id">
            <option value="">-- General --</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= ($row['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['category_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="imsg"><i class="bi bi-card-text"></i> Description *</label>
          <textarea id="imsg" name="itemmsg" required style="min-height:90px;"><?= htmlspecialchars($row['imsg']) ?></textarea>
        </div>

        <div class="form-group">
          <label for="img"><i class="bi bi-image"></i> Replace Product Image (Optional)</label>
          <input type="file" id="img" name="img" accept="image/jpeg,image/png,image/webp">
          <?php if (!empty($row['img'])): ?>
            <div style="font-size:0.8rem;color:var(--text-3);margin-top:4px;">Current image: <code><?= htmlspecialchars($row['img']) ?></code></div>
          <?php endif; ?>
        </div>

        <div style="display:flex;gap:10px;margin-top:6px;">
          <a href="irecord.php" class="btn btn-secondary" style="flex:1;">Cancel</a>
          <button type="submit" class="btn btn-primary" style="flex:2;">
            <i class="bi bi-check-lg"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>

  <?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>

</html>
