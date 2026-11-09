<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

init_session();

if (is_admin()) {
    header('Location: index.php');
    exit;
}

$msg = '';
$mtype = '';

// If a customer is currently logged in, notify them explicitly
if (is_customer()) {
    $msg = 'You are currently signed in with a Customer account (<strong>' . htmlspecialchars($_SESSION['username'] ?? '') . '</strong>). Customer accounts are not permitted in the Admin Panel. Please <a href="../auth/logout.php">Logout</a> first to access administrator tools.';
    $mtype = 'warning';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $msg = 'Invalid security session token. Please try again.';
        $mtype = 'danger';
    } else {
        $adminuser = trim($_POST['adminusername'] ?? '');
        $adminpass = $_POST['adminpassword'] ?? '';

        if (empty($adminuser) || empty($adminpass)) {
            $msg = 'Please enter both username and password.';
            $mtype = 'danger';
        } else {
            $stmt = $conn->prepare("SELECT * FROM cuser WHERE (username = ? OR cemail = ?) LIMIT 1");
            $stmt->bind_param("ss", $adminuser, $adminuser);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($row = $res->fetch_assoc()) {
                if ($row['role'] !== 'Admin') {
                    $msg = 'Access Denied: Customer accounts cannot log in to the Admin Panel.';
                    $mtype = 'danger';
                } elseif (password_verify($adminpass, $row['cpass'])) {
                    login_user($row);
                    header('Location: index.php');
                    exit;
                } else {
                    $msg = 'Invalid administrator password. Please try again or <a href="regadmin.php">reset password here</a>.';
                    $mtype = 'danger';
                }
            } else {
                $msg = 'No administrator account found with that username or email. <a href="regadmin.php">Register admin account here →</a>';
                $mtype = 'danger';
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
  <title>Admin Sign In — BuySphere</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include dirname(__DIR__) . '/includes/header.php'; ?>

  <div class="page-center">
    <div class="form-wrap">
      <div class="form-icon"><i class="bi bi-shield-lock"></i></div>
      <h2>Admin Sign In</h2>
      <p>Authorized store administration access only.</p>

      <?php if ($msg): ?>
        <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
          <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : ($mtype === 'warning' ? 'exclamation-circle' : 'exclamation-triangle') ?>"></i>
          <div><?= $msg ?></div>
        </div>
      <?php endif; ?>

      <form action="loginadmin.php" method="post" style="margin-top:28px;">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="username"><i class="bi bi-person-badge"></i> Admin Username or Email</label>
          <input type="text" id="username" name="adminusername" placeholder="e.g. admin or admin@buysphere.com" required autocomplete="username" value="<?= htmlspecialchars($_POST['adminusername'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="password"><i class="bi bi-lock"></i> Password</label>
          <input type="password" id="password" name="adminpassword" placeholder="••••••••" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px;">
          Sign In to Admin Panel <i class="bi bi-arrow-right"></i>
        </button>
      </form>

      <div style="margin-top:22px;padding-top:18px;border-top:1px solid var(--border);display:flex;flex-direction:column;gap:10px;text-align:center;font-size:0.875rem;">
        <div>
          Need to create or reset an admin? <a href="regadmin.php" style="font-weight:600;">Register Admin →</a>
        </div>
        <div>
          <a href="../index.php" style="color:var(--text-3);"><i class="bi bi-arrow-left"></i> Return to Customer Storefront</a>
        </div>
      </div>
    </div>
  </div>

  <?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>

</html>