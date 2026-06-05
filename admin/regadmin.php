<?php
require_once dirname(__DIR__) . "/config/db.php";
$msg = ''; $mtype = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $username = strtolower(strtok($name, ' '));
    $role = 'Admin';

    try {
        // Fixed SQL: Added missing columns to match the table structure used in customerreg.php (cnum, cage, caddress)
        // Even if empty for admin, the table schema likely requires them or they should be null.
        $sql = "INSERT INTO cuser (cname, cpass, cemail, username, role, cnum, cage, caddress) VALUES (?, ?, ?, ?, ?, 0, 0, '')";
        $params = [$name, $password, $email, $username, $role];
        
        if (mysqli_execute_query($conn, $sql, $params)) {
            $msg = "Admin account created! Username: <strong>$username</strong>. <a href='loginadmin.php'>Login here →</a>";
            $mtype = 'success';
        }
    } catch (mysqli_sql_exception $e) {
        $msg = "Error: Email or Username already exists.";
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
    <title>Admin Registration — BuySphere</title>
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
            <div class="form-icon"><i class="bi bi-shield-plus"></i></div>
            <h2>Admin Registration</h2>
            <p>Create a new administrative account.</p>

            <?php if ($msg): ?>
                <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
                    <i class="bi bi-info-circle"></i>
                    <div><?= $msg ?></div>
                </div>
            <?php endif; ?>

            <form action="regadmin.php" method="post" style="margin-top:24px;">
                <div class="form-group">
                    <label for="name"><i class="bi bi-person"></i> Full Name</label>
                    <input type="text" name="name" id="name" placeholder="Admin Name" required>
                </div>
                <div class="form-group">
                    <label for="email"><i class="bi bi-envelope"></i> Email</label>
                    <input type="email" name="email" id="email" placeholder="admin@buysphere.com" required>
                </div>
                <div class="form-group">
                    <label for="password"><i class="bi bi-lock"></i> Password</label>
                    <input type="password" name="password" id="password" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary btn-full btn-lg">
                    Register Admin <i class="bi bi-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>

</html>