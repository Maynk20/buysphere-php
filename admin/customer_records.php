<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['adminusername']) && empty($_COOKIE['adminusername'])) {
     header("Location: loginadmin.php");
     exit;
}
$person = $_SESSION['adminusername'] ?? ($_COOKIE['adminusername'] ?? 'Guest');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Customer Records — BuySphere</title>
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
                    <h1>Customer Records</h1>
                    <p>Hello, <strong><?= htmlspecialchars($person) ?></strong> — manage all registered users below.</p>
               </div>
               <a href="../customerreg.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-plus"></i> Add Customer
               </a>
          </div>

          <div class="table-wrap">
               <div class="table-scroll">
                    <table>
                         <thead>
                              <tr>
                                   <th>ID</th>
                                   <th>Name</th>
                                   <th>Username</th>
                                   <th>Email</th>
                                   <th>Phone</th>
                                   <th>Age</th>
                                   <th>Address</th>
                                   <th>Role</th>
                                   <th>Actions</th>
                              </tr>
                         </thead>
                         <tbody>
                              <?php
                              require_once dirname(__DIR__) . "/config/db.php";
                              try {
                                   $res = mysqli_query($conn, "SELECT * FROM cuser");
                                   if (mysqli_num_rows($res) === 0): ?>
                                        <tr>
                                             <td colspan="9" class="text-center" style="padding:48px;color:var(--text-3);">
                                                  <i class="bi bi-people" style="font-size:2rem;display:block;margin-bottom:8px;"></i>
                                                  No customers found.
                                             </td>
                                        </tr>
                                        <?php else: while ($row = mysqli_fetch_assoc($res)): ?>
                                             <tr>
                                                  <td><span class="chip chip-indigo">#<?= htmlspecialchars($row['cid'] ?? $row['id'] ?? '0') ?></span></td>
                                                  <td><strong><?= htmlspecialchars($row['cname']) ?></strong></td>
                                                  <td><code><?= htmlspecialchars($row['username']) ?></code></td>
                                                  <td><?= htmlspecialchars($row['cemail']) ?></td>
                                                  <td><?= htmlspecialchars($row['cnum']) ?></td>
                                                  <td><?= htmlspecialchars($row['cage']) ?></td>
                                                  <td style="max-width:150px; font-size:0.8rem;"><?= htmlspecialchars($row['caddress']) ?></td>
                                                  <td><span class="chip <?= $row['role'] === 'Admin' ? 'chip-amber' : 'chip-indigo' ?>"><?= htmlspecialchars($row['role']) ?></span></td>
                                                  <td>
                                                       <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                                            <a href="delete_user.php?id=<?= $row['cid'] ?? $row['id'] ?>" class="btn btn-danger btn-sm"
                                                                 onclick="return confirm('Delete this user permanently?');">
                                                                 <i class="bi bi-trash"></i>
                                                            </a>
                                                       </div>
                                                  </td>
                                             </tr>
                                   <?php endwhile; endif;
                              } catch (mysqli_sql_exception $e) { ?>
                                   <tr>
                                        <td colspan="9" class="text-center" style="color:var(--red);padding:32px;">Database error.</td>
                                   </tr>
                              <?php } ?>
                         </tbody>
                    </table>
               </div>
          </div>

     </div>

     <?php include '../includes/footer.php'; ?>
</body>

</html>