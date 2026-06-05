<?php
require_once __DIR__ . "/config/db.php";
$msg = ''; $mtype = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $cname    = trim($_POST['name']    ?? '');
  $cpass    = trim($_POST['pass']    ?? '');
  $cemail   = trim($_POST['email']   ?? '');
  $cnum     = trim($_POST['num']     ?? '');
  $cage     = intval($_POST['age']   ?? 0);
  $caddress = trim($_POST['address'] ?? '');
  $username = strtolower(strtok($cname, ' '));
//Define User
$role = 'Customer';
  try {
    $sql    = "INSERT INTO cuser (cname,cpass,cemail,cnum,cage,caddress,username, role) VALUES (?,?,?,?,?,?,?,?)";
    $params = [$cname,$cpass,$cemail,$cnum,$cage,$caddress,$username,$role];
    if (mysqli_execute_query($conn, $sql, $params)) {
      $msg   = "Account created! Your username is <strong>$username</strong>. <a href='auth/login.php'>Sign in now →</a>";
      $mtype = 'success';
    } else {
      $msg = 'Insert failed — please try again.'; $mtype = 'danger';
    }
  } catch (mysqli_sql_exception) {
    $msg = 'That email or mobile number may already be registered.'; $mtype = 'danger';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" type="image/png" href="assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account — BuySphere</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<?php include 'includes/header.php'; ?>

<div class="page-center">
  <div class="form-wrap" style="max-width:520px;">
    <div class="form-icon"><i class="bi bi-person-badge"></i></div>
    <h2>Create Account</h2>
    <p>Join BuySphere and start shopping in seconds.</p>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $mtype ?>">
      <i class="bi bi-<?= $mtype==='success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
      <div><?= $msg ?></div>
    </div>
    <?php endif; ?>

    <form action="customerreg.php" method="post" style="margin-top:24px;">
      <div class="form-group">
        <label for="name"><i class="bi bi-person"></i> Full Name</label>
        <input type="text" id="name" name="name" placeholder="Mayank Thakkar" required>
      </div>
      <div class="form-group">
        <label for="pass"><i class="bi bi-lock"></i> Password</label>
        <input type="password" id="pass" name="pass" placeholder="••••••••" required>
      </div>
      <div class="form-group">
        <label for="email"><i class="bi bi-envelope"></i> Email</label>
        <input type="email" id="email" name="email" placeholder="you@example.com" required>
      </div>
      <div class="form-group">
        <label for="num"><i class="bi bi-phone"></i> Mobile Number</label>
        <input type="number" id="num" name="num" placeholder="9876543210">
      </div>
      <div class="form-group">
        <label for="age"><i class="bi bi-calendar3"></i> Age</label>
        <input type="number" id="age" name="age" placeholder="25" min="1" max="120">
      </div>
      <div class="form-group">
        <label for="address"><i class="bi bi-geo-alt"></i> Address</label>
        <textarea id="address" name="address" placeholder="123 Main St, City…"></textarea>
      </div>
      <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:6px;">
        <i class="bi bi-person-check"></i> Create Account
      </button>
    </form>

    <div class="form-footer-link">Already have an account? <a href="auth/login.php">Sign in</a></div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>