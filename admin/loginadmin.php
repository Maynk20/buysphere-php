<?php
// require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/config/db.php";
session_start();
$msg = '';
$mtype = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     $adminuser = trim($_POST['adminusername'] ?? '');
     $adminpass = trim($_POST['adminpassword'] ?? '');
     try {
          $res = mysqli_execute_query($conn, "SELECT * FROM cuser WHERE username=? AND cpass=? AND role='Admin'", [$adminuser, $adminpass]);
          if ($row = mysqli_fetch_assoc($res)) {
               $_SESSION['adminusername'] = $row['username'];
               $_SESSION['adminpassword'] = $row['cpass'];
               setcookie('adminusername', $row['username'], time() + 86400 * 8, '/');
               setcookie('adminpassword', $row['cpass'],    time() + 86400 * 8, '/');
               header('Location: index.php');
               exit;
          } else {
               $msg = 'Invalid username or password.';
               $mtype = 'danger';
          }
     } catch (mysqli_sql_exception) {
          $msg = 'Server error — please try again later.';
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
     <title>Sign In — BuySphere</title>
     <link rel="preconnect" href="https://fonts.googleapis.com">
     <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
     <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
     <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
     <?php include '../includes/header.php'; ?>

     <div class="page-center">
          <div class="form-wrap">
               <div class="form-icon"><i class="bi bi-shield-lock"></i></div>
               <h2>Welcome back Admin</h2>
               <p>Sign in to your BuySphere account.</p>

               <?php if ($msg): ?>
                    <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
                         <i class="bi bi-exclamation-circle"></i>
                         <div><?= $msg ?></div>
                    </div>
               <?php endif; ?>

               <form action="loginadmin.php" method="post" style="margin-top:28px;">
                    <div class="form-group">
                         <label for="username"><i class="bi bi-person"></i> Username</label>
                         <input type="text" id="username" name="adminusername" placeholder="e.g. mayank" required autocomplete="username">
                    </div>
                    <div class="form-group">
                         <label for="password"><i class="bi bi-lock"></i> Password</label>
                         <input type="password" id="password" name="adminpassword" placeholder="••••••••" required autocomplete="current-password">
                    </div>
                    <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px;">
                         Sign In <i class="bi bi-arrow-right"></i>
                    </button>
               </form>

               <div class="form-footer-link" style="margin-top:18px;">
                    Don't have an account? <a href="regadmin.php">Register →</a>
               </div>
          </div>
     </div>

     <?php include '../includes/footer.php'; ?>
</body>

</html>