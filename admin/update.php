<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['adminusername']) && empty($_COOKIE['adminusername'])) {
  header("Location: loginadmin.php");
  exit;
}

require_once dirname(__DIR__) . "/config/db.php";
$msg = ''; $mtype = '';

$id  = intval($_GET['id'] ?? $_POST['updateid'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $in = trim($_POST['itemname']  ?? '');
  $ip = floatval($_POST['itemprice'] ?? 0);
  $im = trim($_POST['itemmsg']   ?? '');
  $uid = intval($_POST['updateid'] ?? 0);
  try {
    $stmt = $conn->prepare("UPDATE items SET iname=?, iprice=?, imsg=? WHERE iid=?");
    $stmt->bind_param('sssi', $in, $ip, $im, $uid);
    if ($stmt->execute()) { header('Location: irecord.php'); exit; }
    else { $msg = 'Update failed.'; $mtype = 'danger'; }
  } catch (mysqli_sql_exception) { $msg = 'Database error.'; $mtype = 'danger'; }
}

$row = null;
if ($id > 0) {
  try {
    $res = mysqli_execute_query($conn, "SELECT * FROM items WHERE iid=?", [$id]);
    $row = mysqli_fetch_assoc($res);
  } catch (mysqli_sql_exception) {}
}
if (!$row) { header('Location: irecord.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Product — BuySphere</title>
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
    <div class="form-icon" style="background:var(--indigo-light);color:var(--indigo);">
      <i class="bi bi-pencil-square"></i>
    </div>
    <h2>Edit Product</h2>
    <p>Update the fields below for <strong><?= htmlspecialchars($row['iname']) ?></strong>.</p>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
      <i class="bi bi-exclamation-triangle"></i>
      <div><?= $msg ?></div>
    </div>
    <?php endif; ?>

    <form action="update.php" method="post" style="margin-top:24px;">
      <input type="hidden" name="updateid" value="<?= $row['iid'] ?>">

      <div class="form-group">
        <label for="iname"><i class="bi bi-tag"></i> Product Name</label>
        <input type="text" id="iname" name="itemname" value="<?= htmlspecialchars($row['iname']) ?>" required>
      </div>
      <div class="form-group">
        <label for="iprice"><i class="bi bi-currency-rupee"></i> Price (INR)</label>
        <input type="number" id="iprice" name="itemprice" value="<?= htmlspecialchars($row['iprice']) ?>" step="0.01" min="0" required>
      </div>
      <div class="form-group">
        <label for="imsg"><i class="bi bi-card-text"></i> Description</label>
        <textarea id="imsg" name="itemmsg" required><?= htmlspecialchars($row['imsg']) ?></textarea>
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

<?php include '../includes/footer.php'; ?>
</body>
</html>