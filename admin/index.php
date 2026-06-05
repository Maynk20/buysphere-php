<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['adminusername']) && empty($_COOKIE['adminusername'])) {
     header("Location: loginadmin.php");
     exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
     <link rel="icon" type="image/png" href="../assets/favicon.png">
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Admin — BuySphere</title>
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
                    <h1>Admin Panel</h1>
                    <p>Manage your store, inventory, and customers.</p>
               </div>
               <a href="../index.php" class="btn btn-secondary btn-sm">
                    <i class="bi bi-shop"></i> Live Store
               </a>

               <!-- <div class="buttons"> -->
               <a href="regadmin.php" class="btn btn-secondary btn-sm">
                    <i class="bi bi-person-plus-fill"></i> Register Admin
               </a>
               <a href="loginadmin.php" class="btn btn-secondary btn-sm">
                    <i class="bi bi-shield-lock"></i> Login Admin
               </a>
               <!-- </div> -->
          </div>
          <div class="admin-grid">
               <!-- Item Management -->
               <div class="admin-card">
                    <div class="admin-card-header">
                         <div class="admin-card-icon indigo"><i class="bi bi-box-seam"></i></div>
                         <div>
                              <h3>Product Management</h3>
                              <p style="font-size:.8rem;margin:0;">Add, view, or delete items</p>
                         </div>
                    </div>
                    <ul class="admin-links">
                         <li>
                              <a href="itemreg.php">
                                   <span><i class="bi bi-plus-circle" style="margin-right:8px;"></i>Register New Product</span>
                                   <i class="bi bi-chevron-right link-arrow"></i>
                              </a>
                         </li>
                         <li>
                              <a href="irecord.php">
                                   <span><i class="bi bi-table" style="margin-right:8px;"></i>View All Products</span>
                                   <i class="bi bi-chevron-right link-arrow"></i>
                              </a>
                         </li>
                    </ul>
               </div>

               <!-- User Management -->
               <div class="admin-card">
                    <div class="admin-card-header">
                         <div class="admin-card-icon amber"><i class="bi bi-people"></i></div>
                         <div>
                              <h3>User Management</h3>
                              <p style="font-size:.8rem;margin:0;">Manage accounts &amp; access</p>
                         </div>
                    </div>
                    <ul class="admin-links">
                         <li>
                              <a href="../customerreg.php">
                                   <span><i class="bi bi-person-plus" style="margin-right:8px;"></i>Register New Customer</span>
                                   <i class="bi bi-chevron-right link-arrow"></i>
                              </a>
                         </li>
                         <li>
                              <a href="../auth/login.php">
                                   <span><i class="bi bi-box-arrow-in-right" style="margin-right:8px;"></i>Customer Login Page</span>
                                   <i class="bi bi-chevron-right link-arrow"></i>
                              </a>
                         </li>
                         <li>
                              <a href="customer_records.php">
                                   <span><i class="bi bi-table" style="margin-right:8px;"></i>View All Customer</span>
                                   <i class="bi bi-chevron-right link-arrow"></i>
                              </a>
                         </li>
                    </ul>
               </div>
          </div>
     </div>

     <?php include '../includes/footer.php'; ?>
</body>

</html>