<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_login();

$user = current_user();
$userId = (int)$user['id'];

$msg = '';
$mtype = '';

// Handle profile updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $msg = 'Invalid security session token. Please try again.';
        $mtype = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $name    = trim($_POST['name'] ?? '');
            $num     = trim($_POST['num'] ?? '');
            $age     = intval($_POST['age'] ?? 0);
            $address = trim($_POST['address'] ?? '');

            if (empty($name)) {
                $msg = 'Full Name cannot be empty.';
                $mtype = 'danger';
            } else {
                $stmt = $conn->prepare("UPDATE cuser SET cname = ?, cnum = ?, cage = ?, caddress = ? WHERE cid = ?");
                $stmt->bind_param("ssisi", $name, $num, $age, $address, $userId);
                if ($stmt->execute()) {
                    $_SESSION['user_name'] = $name;
                    $msg = 'Your profile details have been successfully updated.';
                    $mtype = 'success';
                } else {
                    $msg = 'Failed to update profile. Please try again.';
                    $mtype = 'danger';
                }
            }
        } elseif ($action === 'change_password') {
            $currentPass = $_POST['current_password'] ?? '';
            $newPass     = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            if (empty($currentPass) || empty($newPass) || empty($confirmPass)) {
                $msg = 'Please fill in all password fields.';
                $mtype = 'danger';
            } elseif ($newPass !== $confirmPass) {
                $msg = 'New passwords do not match.';
                $mtype = 'danger';
            } elseif (strlen($newPass) < 6) {
                $msg = 'New password must be at least 6 characters.';
                $mtype = 'danger';
            } else {
                // Fetch current hash
                $pStmt = $conn->prepare("SELECT cpass FROM cuser WHERE cid = ? LIMIT 1");
                $pStmt->bind_param("i", $userId);
                $pStmt->execute();
                $pRow = $pStmt->get_result()->fetch_assoc();

                if ($pRow && password_verify($currentPass, $pRow['cpass'])) {
                    $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                    $uStmt = $conn->prepare("UPDATE cuser SET cpass = ? WHERE cid = ?");
                    $uStmt->bind_param("si", $newHash, $userId);
                    if ($uStmt->execute()) {
                        $msg = 'Password changed successfully.';
                        $mtype = 'success';
                    } else {
                        $msg = 'Could not update password.';
                        $mtype = 'danger';
                    }
                } else {
                    $msg = 'Current password is incorrect.';
                    $mtype = 'danger';
                }
            }
        }
    }
}

// Fetch current user record
$stmt = $conn->prepare("SELECT * FROM cuser WHERE cid = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile — BuySphere</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include '../includes/header.php'; ?>

  <div class="container">
    <div class="page-header">
      <div>
        <h1>Account Settings</h1>
        <p>Manage your personal profile and account credentials.</p>
      </div>
      <a href="../items/orders.php" class="btn btn-secondary btn-sm">
        <i class="bi bi-bag-check"></i> View Orders
      </a>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $mtype ?>">
        <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <div><?= $msg ?></div>
      </div>
    <?php endif; ?>

    <div class="purchase-layout">
      <!-- Profile Information -->
      <div class="form-wrap" style="max-width:none;">
        <h3 style="margin-bottom:6px;"><i class="bi bi-person"></i> Personal Details</h3>
        <p style="color:var(--text-3);font-size:0.85rem;margin-bottom:20px;">Your default shipping details and contact information.</p>

        <form action="profile.php" method="post" style="box-shadow:none;padding:0;max-width:none;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_profile">

          <div class="form-group">
            <label for="username"><i class="bi bi-at"></i> Username (Immutable)</label>
            <input type="text" id="username" value="<?= htmlspecialchars($profile['username']) ?>" disabled style="background:var(--bg-card);color:var(--text-3);">
          </div>

          <div class="form-group">
            <label for="email"><i class="bi bi-envelope"></i> Registered Email (Immutable)</label>
            <input type="email" id="email" value="<?= htmlspecialchars($profile['cemail']) ?>" disabled style="background:var(--bg-card);color:var(--text-3);">
          </div>

          <div class="form-group">
            <label for="name"><i class="bi bi-person"></i> Full Name *</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($profile['cname']) ?>" required>
          </div>

          <div class="form-group">
            <label for="num"><i class="bi bi-telephone"></i> Phone Number</label>
            <input type="text" id="num" name="num" value="<?= htmlspecialchars($profile['cnum']) ?>">
          </div>

          <div class="form-group">
            <label for="age"><i class="bi bi-calendar"></i> Age</label>
            <input type="number" id="age" name="age" value="<?= htmlspecialchars($profile['cage'] ?: '') ?>" min="1" max="120">
          </div>

          <div class="form-group">
            <label for="address"><i class="bi bi-geo-alt"></i> Shipping Address</label>
            <textarea id="address" name="address" style="min-height:80px;"><?= htmlspecialchars($profile['caddress']) ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg"></i> Update Profile
          </button>
        </form>
      </div>

      <!-- Password Update -->
      <div class="form-wrap" style="max-width:none;">
        <h3 style="margin-bottom:6px;"><i class="bi bi-shield-lock"></i> Security &amp; Password</h3>
        <p style="color:var(--text-3);font-size:0.85rem;margin-bottom:20px;">Change your login password securely.</p>

        <form action="profile.php" method="post" style="box-shadow:none;padding:0;max-width:none;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">

          <div class="form-group">
            <label for="current_password"><i class="bi bi-lock"></i> Current Password *</label>
            <input type="password" id="current_password" name="current_password" placeholder="••••••••" required autocomplete="current-password">
          </div>

          <div class="form-group">
            <label for="new_password"><i class="bi bi-key"></i> New Password *</label>
            <input type="password" id="new_password" name="new_password" placeholder="••••••••" required minlength="6" autocomplete="new-password">
          </div>

          <div class="form-group">
            <label for="confirm_password"><i class="bi bi-key-fill"></i> Confirm New Password *</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••" required minlength="6" autocomplete="new-password">
          </div>

          <button type="submit" class="btn btn-secondary">
            <i class="bi bi-shield-check"></i> Change Password
          </button>
        </form>
      </div>
    </div>
  </div>

  <?php include '../includes/footer.php'; ?>
</body>

</html>

