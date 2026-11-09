<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

init_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        // Fallback for logout - allow logout even if token expired or mismatch
    }
    $wasAdmin = is_admin();
    logout_user();
    if ($wasAdmin) {
        header('Location: ../admin/loginadmin.php');
    } else {
        header('Location: login.php');
    }
    exit;
}

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign Out — BuySphere</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include '../includes/header.php'; ?>

  <div class="page-center">
    <div class="form-wrap text-center" style="max-width:400px;">
      <div class="form-icon" style="margin:0 auto 20px; background:var(--red-light); color:var(--red);">
        <i class="bi bi-box-arrow-left"></i>
      </div>
      <h2>Sign out?</h2>
      <p style="margin-bottom:28px;">You will need to sign in again to access your orders and account.</p>
      <form action="logout.php" method="post" style="display:flex;gap:10px;background:none;box-shadow:none;padding:0;max-width:none;">
        <?= csrf_field() ?>
        <a href="../index.php" class="btn btn-secondary" style="flex:1;">Cancel</a>
        <button type="submit" name="logout" class="btn btn-danger" style="flex:1;">
          <i class="bi bi-box-arrow-right"></i> Sign Out
        </button>
      </form>
    </div>
  </div>

  <?php include '../includes/footer.php'; ?>
</body>

</html>
