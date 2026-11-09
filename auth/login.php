<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

init_session();

if (is_logged_in()) {
    if (is_admin()) {
        header('Location: ../admin/index.php');
    } else {
        header('Location: ../index.php');
    }
    exit;
}

$msg = '';
$mtype = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $msg = 'Invalid security session token. Please try again.';
        $mtype = 'danger';
    } else {
        $loginInput = trim($_POST['username'] ?? '');
        $password   = $_POST['password'] ?? '';

        if (empty($loginInput) || empty($password)) {
            $msg = 'Please enter both username/email and password.';
            $mtype = 'danger';
        } else {
            $stmt = $conn->prepare("SELECT * FROM cuser WHERE username = ? OR cemail = ? LIMIT 1");
            $stmt->bind_param("ss", $loginInput, $loginInput);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($row = $res->fetch_assoc()) {
                if (password_verify($password, $row['cpass'])) {
                    login_user($row);

                    // Redirect based on role or intended destination
                    $redirect = trim($_GET['redirect'] ?? '');
                    if (!empty($redirect) && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
                        header("Location: $redirect");
                    } elseif ($row['role'] === 'Admin') {
                        header('Location: ../admin/index.php');
                    } else {
                        header('Location: ../index.php');
                    }
                    exit;
                } else {
                    $msg = 'Invalid username or password.';
                    $mtype = 'danger';
                }
            } else {
                $msg = 'Invalid username or password.';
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
    <h2>Welcome Back</h2>
    <p>Sign in to your BuySphere account.</p>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
      <i class="bi bi-exclamation-circle"></i>
      <div><?= $msg ?></div>
    </div>
    <?php endif; ?>

    <form action="login.php<?= !empty($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>" method="post" style="margin-top:28px;">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="username"><i class="bi bi-person"></i> Username or Email</label>
        <input type="text" id="username" name="username" placeholder="e.g. mayank or user@example.com" required autocomplete="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="password"><i class="bi bi-lock"></i> Password</label>
        <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px;">
        Sign In <i class="bi bi-arrow-right"></i>
      </button>
    </form>

    <div class="form-footer-link" style="margin-top:18px;">
      Don't have an account? <a href="../customerreg.php">Register →</a>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
