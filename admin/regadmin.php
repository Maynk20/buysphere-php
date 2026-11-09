<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

init_session();

$msg = '';
$mtype = '';
$showOverwriteOption = false;

$formData = [
    'name'     => '',
    'username' => '',
    'email'    => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $msg = 'Invalid security session token. Please try again.';
        $mtype = 'danger';
    } else {
        $formData['name']     = trim($_POST['name'] ?? '');
        $formData['username'] = strtolower(trim($_POST['username'] ?? ''));
        $formData['email']    = trim($_POST['email'] ?? '');
        $password             = $_POST['password'] ?? '';
        $confirmPassword      = $_POST['confirm_password'] ?? '';
        $overwrite            = isset($_POST['overwrite_admin']) && $_POST['overwrite_admin'] === '1';

        // Auto-generate username from full name if left empty
        if (empty($formData['username']) && !empty($formData['name'])) {
            $base = preg_replace('/[^a-z0-9]/', '', strtolower(strtok($formData['name'], ' ')));
            $formData['username'] = $base . rand(100, 999);
        }

        if (empty($formData['name']) || empty($password) || empty($formData['email']) || empty($formData['username'])) {
            $msg = 'Please fill in all required fields.';
            $mtype = 'danger';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $msg = 'Please enter a valid email address.';
            $mtype = 'danger';
        } elseif (strlen($password) < 6) {
            $msg = 'Password must be at least 6 characters long.';
            $mtype = 'danger';
        } elseif (!empty($confirmPassword) && $password !== $confirmPassword) {
            $msg = 'Passwords do not match. Please re-enter.';
            $mtype = 'danger';
        } elseif (!preg_match('/^[a-z0-9_]{3,30}$/', $formData['username'])) {
            $msg = 'Username must be 3-30 characters (lowercase letters, numbers, and underscores only).';
            $mtype = 'danger';
        } else {
            // Check if username already exists in cuser
            $checkStmt = $conn->prepare("SELECT cid, role, cname, cemail FROM cuser WHERE username = ? LIMIT 1");
            $checkStmt->bind_param("s", $formData['username']);
            $checkStmt->execute();
            $existing = $checkStmt->get_result()->fetch_assoc();

            if ($existing) {
                if ($existing['role'] === 'Admin') {
                    if ($overwrite) {
                        // User explicitly confirmed resetting / updating this admin's password
                        $hashed = password_hash($password, PASSWORD_DEFAULT);
                        $upStmt = $conn->prepare("UPDATE cuser SET cname = ?, cpass = ?, cemail = ? WHERE cid = ? AND role = 'Admin'");
                        $upStmt->bind_param("sssi", $formData['name'], $hashed, $formData['email'], $existing['cid']);

                        if ($upStmt->execute()) {
                            $msg = "Administrator account <strong>" . htmlspecialchars($formData['username']) . "</strong> updated successfully with your new password! <a href='loginadmin.php' class='btn btn-primary btn-sm' style='margin-left:10px;'>Sign In Now →</a>";
                            $mtype = 'success';
                            $formData = ['name' => '', 'username' => '', 'email' => ''];
                        } else {
                            $msg = 'Failed to update administrator account.';
                            $mtype = 'danger';
                        }
                    } else {
                        $msg = "Administrator username '<strong>" . htmlspecialchars($formData['username']) . "</strong>' already exists. If you want to set a new password for this admin, check the confirmation box below and submit again, or choose a different username.";
                        $mtype = 'amber';
                        $showOverwriteOption = true;
                    }
                } else {
                    $msg = "The username '<strong>" . htmlspecialchars($formData['username']) . "</strong>' is already registered to a customer account. Please choose a different username for the administrator.";
                    $mtype = 'danger';
                }
            } else {
                // Check if email is already taken by another account
                $emailStmt = $conn->prepare("SELECT cid, role FROM cuser WHERE cemail = ? LIMIT 1");
                $emailStmt->bind_param("s", $formData['email']);
                $emailStmt->execute();
                if ($emailStmt->get_result()->num_rows > 0) {
                    $msg = "The email '<strong>" . htmlspecialchars($formData['email']) . "</strong>' is already registered to an existing account. Please enter another email address.";
                    $mtype = 'danger';
                } else {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $role = 'Admin';
                    $insertStmt = $conn->prepare("INSERT INTO cuser (cname, cpass, cemail, username, role, cnum, cage, caddress) VALUES (?, ?, ?, ?, ?, '0', 0, 'Headquarters')");
                    $insertStmt->bind_param("sssss", $formData['name'], $hashed, $formData['email'], $formData['username'], $role);

                    if ($insertStmt->execute()) {
                        $msg = "New administrator <strong>" . htmlspecialchars($formData['username']) . "</strong> registered successfully! <a href='loginadmin.php' class='btn btn-primary btn-sm' style='margin-left:10px;'>Sign In to Admin Portal →</a>";
                        $mtype = 'success';
                        $formData = ['name' => '', 'username' => '', 'email' => ''];
                    } else {
                        $msg = 'Failed to register administrator: ' . htmlspecialchars($conn->error);
                        $mtype = 'danger';
                    }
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
  <title>Admin Registration — BuySphere Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include dirname(__DIR__) . '/includes/header.php'; ?>

  <div class="page-center">
    <div class="form-wrap" style="max-width:520px;">
      <div class="form-icon"><i class="bi bi-shield-plus"></i></div>
      <h2>Create Admin Account</h2>
      <p>Register or configure authorized store administrator privileges.</p>

      <?php if ($msg): ?>
        <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
          <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : ($mtype === 'amber' ? 'exclamation-circle' : 'exclamation-triangle') ?>"></i>
          <div><?= $msg ?></div>
        </div>
      <?php endif; ?>

      <form action="regadmin.php" method="post" style="margin-top:24px;">
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="name"><i class="bi bi-person"></i> Full Name *</label>
          <input type="text" name="name" id="name" value="<?= htmlspecialchars($formData['name']) ?>" placeholder="e.g. Mayank Thakkar" required>
        </div>

        <div class="form-group">
          <label for="username"><i class="bi bi-at"></i> Admin Username *</label>
          <input type="text" name="username" id="username" value="<?= htmlspecialchars($formData['username']) ?>" placeholder="e.g. admin or admin_mayank" required autocomplete="username">
          <small style="color:var(--text-3);font-size:0.75rem;">Allowed: letters, numbers, and underscores (3-30 chars)</small>
        </div>

        <div class="form-group">
          <label for="email"><i class="bi bi-envelope"></i> Email Address *</label>
          <input type="email" name="email" id="email" value="<?= htmlspecialchars($formData['email']) ?>" placeholder="admin@buysphere.com" required autocomplete="email">
        </div>

        <div class="form-group">
          <label for="password"><i class="bi bi-lock"></i> Password * (min. 6 chars)</label>
          <input type="password" name="password" id="password" placeholder="••••••••" required minlength="6" autocomplete="new-password">
        </div>

        <div class="form-group">
          <label for="confirm_password"><i class="bi bi-shield-lock"></i> Confirm Password *</label>
          <input type="password" name="confirm_password" id="confirm_password" placeholder="••••••••" required minlength="6" autocomplete="new-password">
        </div>

        <?php if ($showOverwriteOption): ?>
          <div style="background:var(--amber-light);border:1px solid #fcd34d;border-radius:var(--radius-sm);padding:12px;margin-bottom:16px;">
            <label style="display:flex;align-items:flex-start;gap:8px;font-size:0.85rem;color:var(--text-1);cursor:pointer;">
              <input type="checkbox" name="overwrite_admin" value="1" style="margin-top:3px;" required>
              <span><strong>Yes, update this existing administrator's password and profile</strong></span>
            </label>
          </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary btn-full btn-lg">
          <i class="bi bi-shield-plus"></i> Save Administrator Account
        </button>
      </form>

      <div style="display:flex;justify-content:space-between;margin-top:20px;font-size:0.85rem;">
        <a href="loginadmin.php"><i class="bi bi-shield-lock"></i> Sign In as Admin →</a>
        <a href="../index.php">← Return to Store</a>
      </div>
    </div>
  </div>

  <?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>

</html>