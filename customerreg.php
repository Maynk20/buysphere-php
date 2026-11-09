<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/auth.php";

init_session();

// If already logged in, redirect to home
if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$msg = '';
$mtype = '';

$formData = [
    'name'     => '',
    'username' => '',
    'email'    => '',
    'num'      => '',
    'age'      => '',
    'address'  => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $msg = 'Invalid security token. Please refresh and try again.';
        $mtype = 'danger';
    } else {
        $formData['name']     = trim($_POST['name'] ?? '');
        $formData['username'] = strtolower(trim($_POST['username'] ?? ''));
        $formData['email']    = trim($_POST['email'] ?? '');
        $formData['num']      = trim($_POST['num'] ?? '');
        $formData['age']      = intval($_POST['age'] ?? 0);
        $formData['address']  = trim($_POST['address'] ?? '');
        $password             = $_POST['pass'] ?? '';

        // Auto-generate username from name if blank
        if (empty($formData['username']) && !empty($formData['name'])) {
            $baseUser = preg_replace('/[^a-z0-9]/', '', strtolower(strtok($formData['name'], ' ')));
            $formData['username'] = $baseUser . rand(100, 999);
        }

        // Validations
        if (empty($formData['name']) || empty($password) || empty($formData['email']) || empty($formData['username'])) {
            $msg = 'Please fill in all required fields.';
            $mtype = 'danger';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $msg = 'Please enter a valid email address.';
            $mtype = 'danger';
        } elseif (strlen($password) < 6) {
            $msg = 'Password must be at least 6 characters long.';
            $mtype = 'danger';
        } elseif (!preg_match('/^[a-z0-9_]{3,30}$/', $formData['username'])) {
            $msg = 'Username must be 3-30 characters and contain only letters, numbers, and underscores.';
            $mtype = 'danger';
        } else {
            // Check for existing username or email
            $checkStmt = $conn->prepare("SELECT cid FROM cuser WHERE username = ? OR cemail = ? LIMIT 1");
            $checkStmt->bind_param("ss", $formData['username'], $formData['email']);
            $checkStmt->execute();
            $checkRes = $checkStmt->get_result();

            if ($checkRes->num_rows > 0) {
                $msg = 'That username or email is already registered. Please sign in or use a different one.';
                $mtype = 'danger';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $role = 'Customer';

                $insertStmt = $conn->prepare("INSERT INTO cuser (cname, cpass, cemail, cnum, cage, caddress, username, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $insertStmt->bind_param(
                    "ssssisss",
                    $formData['name'],
                    $hashedPassword,
                    $formData['email'],
                    $formData['num'],
                    $formData['age'],
                    $formData['address'],
                    $formData['username'],
                    $role
                );

                if ($insertStmt->execute()) {
                    $newId = $insertStmt->insert_id;
                    $msg = "Account created successfully! Your username is <strong>" . htmlspecialchars($formData['username']) . "</strong>. <a href='auth/login.php'>Sign in now →</a>";
                    $mtype = 'success';
                    $formData = ['name' => '', 'username' => '', 'email' => '', 'num' => '', 'age' => '', 'address' => ''];
                } else {
                    $msg = 'Registration failed. Please try again.';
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
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="name"><i class="bi bi-person"></i> Full Name *</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($formData['name']) ?>" placeholder="e.g. Mayank Thakkar" required>
      </div>
      <div class="form-group">
        <label for="username"><i class="bi bi-at"></i> Username *</label>
        <input type="text" id="username" name="username" value="<?= htmlspecialchars($formData['username']) ?>" placeholder="e.g. mayank_t" required autocomplete="username">
      </div>
      <div class="form-group">
        <label for="email"><i class="bi bi-envelope"></i> Email *</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($formData['email']) ?>" placeholder="you@example.com" required autocomplete="email">
      </div>
      <div class="form-group">
        <label for="pass"><i class="bi bi-lock"></i> Password * (min. 6 characters)</label>
        <input type="password" id="pass" name="pass" placeholder="••••••••" required minlength="6" autocomplete="new-password">
      </div>
      <div class="form-group">
        <label for="num"><i class="bi bi-phone"></i> Mobile Number</label>
        <input type="text" id="num" name="num" value="<?= htmlspecialchars($formData['num']) ?>" placeholder="9876543210">
      </div>
      <div class="form-group">
        <label for="age"><i class="bi bi-calendar3"></i> Age</label>
        <input type="number" id="age" name="age" value="<?= htmlspecialchars($formData['age'] ?: '') ?>" placeholder="25" min="1" max="120">
      </div>
      <div class="form-group">
        <label for="address"><i class="bi bi-geo-alt"></i> Address</label>
        <textarea id="address" name="address" placeholder="123 Main St, City…"><?= htmlspecialchars($formData['address']) ?></textarea>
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
