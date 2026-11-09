<?php
require_once __DIR__ . '/auth.php';
init_session();

$sn = $_SERVER['SCRIPT_NAME'] ?? '';
$bp = (strpos($sn, '/items/') !== false || strpos($sn, '/auth/') !== false || strpos($sn, '/admin/') !== false) ? '../' : './';
$inAdmin = (strpos($sn, '/admin/') !== false);

$loggedIn = is_logged_in();
$userAdmin = is_admin();
$currentUser = current_user();
$displayUser = $currentUser ? htmlspecialchars($currentUser['name'] ?: $currentUser['username']) : '';

$isHome = basename($sn) === 'index.php' && $bp === './';

// Cart counter
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = array_sum($_SESSION['cart']);
}
$cartCountDisplay = $cartCount > 99 ? '99+' : $cartCount;
$cartPath = $bp . 'items/cart.php';
?>
<nav class="navbar" id="main-navbar">
  <div class="navbar-container">

    <?php if ($inAdmin): ?>
      <!-- ================= ADMIN PANEL NAVIGATION ================= -->
      <a href="<?= $bp ?>admin/index.php" class="navbar-brand">
        Buy<span style="color:var(--indigo)">Sphere</span> <span class="chip chip-amber" style="font-size:0.72rem;padding:2px 8px;margin-left:6px;vertical-align:middle;">Admin Panel</span>
      </a>

      <ul class="navbar-menu" id="nav-menu">
        <li class="navbar-item <?= basename($sn) === 'index.php' ? 'active' : '' ?>">
          <a href="<?= $bp ?>admin/index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        </li>
        <li class="navbar-item <?= basename($sn) === 'irecord.php' || basename($sn) === 'update.php' ? 'active' : '' ?>">
          <a href="<?= $bp ?>admin/irecord.php"><i class="bi bi-box-seam"></i> Products</a>
        </li>
        <li class="navbar-item <?= basename($sn) === 'itemreg.php' ? 'active' : '' ?>">
          <a href="<?= $bp ?>admin/itemreg.php"><i class="bi bi-plus-circle"></i> Add Product</a>
        </li>
        <li class="navbar-item <?= basename($sn) === 'orders.php' ? 'active' : '' ?>">
          <a href="<?= $bp ?>admin/orders.php"><i class="bi bi-cart-check"></i> Orders</a>
        </li>
        <li class="navbar-item <?= basename($sn) === 'customer_records.php' ? 'active' : '' ?>">
          <a href="<?= $bp ?>admin/customer_records.php"><i class="bi bi-people"></i> Customers</a>
        </li>
        <li class="navbar-item <?= basename($sn) === 'regadmin.php' ? 'active' : '' ?>">
          <a href="<?= $bp ?>admin/regadmin.php"><i class="bi bi-shield-plus"></i> Add Admin</a>
        </li>
      </ul>

      <div class="navbar-auth" id="nav-auth">
        <a href="<?= $bp ?>index.php" class="btn btn-ghost btn-sm" title="View Storefront">
          <i class="bi bi-shop"></i> Storefront
        </a>
        <?php if ($userAdmin): ?>
          <span class="navbar-user" title="Administrator Account">
            <i class="bi bi-shield-check"></i>&nbsp;<?= $displayUser ?>
          </span>
          <a href="<?= $bp ?>auth/logout.php" class="btn btn-secondary btn-sm" title="Sign Out">
            <i class="bi bi-box-arrow-right"></i> Logout
          </a>
        <?php else: ?>
          <a href="<?= $bp ?>admin/loginadmin.php" class="btn btn-primary btn-sm">Admin Sign In</a>
        <?php endif; ?>
      </div>

    <?php else: ?>
      <!-- Storefront Navigation -->
      <a href="<?= $bp ?>index.php" class="navbar-brand">
        Buy<span style="color:var(--indigo)">Sphere</span><span class="brand-dot"></span>
      </a>

      <ul class="navbar-menu" id="nav-menu">
        <li class="navbar-item <?= $isHome ? 'active' : '' ?>">
          <a href="<?= $bp ?>index.php"><i class="bi bi-grid-3x3-gap"></i> Store</a>
        </li>
        <li class="navbar-item <?= basename($sn) === 'about.php' ? 'active' : '' ?>">
          <a href="<?= $bp ?>includes/about.php"><i class="bi bi-info-circle"></i> About Us</a>
        </li>
        <li class="navbar-item <?= basename($sn) === 'contact.php' ? 'active' : '' ?>">
          <a href="<?= $bp ?>includes/contact.php"><i class="bi bi-question-circle"></i> Help</a>
        </li>
        <?php if ($loggedIn): ?>
          <li class="navbar-item <?= basename($sn) === 'orders.php' ? 'active' : '' ?>">
            <a href="<?= $bp ?>items/orders.php"><i class="bi bi-bag-check"></i> My Orders</a>
          </li>
        <?php endif; ?>
      </ul>

      <div class="navbar-auth" id="nav-auth">
        <!-- Cart Icon -->
        <a href="<?= $cartPath ?>" class="cart-icon-btn" id="cart-nav-btn" title="My Cart" aria-label="View cart">
          <i class="bi bi-cart3"></i>
          <?php if ($cartCount > 0): ?>
            <span class="cart-badge" id="cart-badge"><?= $cartCountDisplay ?></span>
          <?php else: ?>
            <span class="cart-badge cart-badge-empty" id="cart-badge">0</span>
          <?php endif; ?>
        </a>

        <?php if ($loggedIn): ?>
          <a href="<?= $bp ?>auth/profile.php" class="navbar-user" title="View Account Profile">
            <i class="bi bi-person-circle"></i>&nbsp;<?= $displayUser ?>
          </a>
          <a href="<?= $bp ?>auth/logout.php" class="btn btn-secondary btn-sm" title="Sign Out">
            <i class="bi bi-box-arrow-right"></i> Logout
          </a>
        <?php else: ?>
          <a href="<?= $bp ?>auth/login.php" class="btn btn-ghost btn-sm">Sign In</a>
          <a href="<?= $bp ?>customerreg.php" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus"></i> Register
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <button class="nav-toggle" id="nav-toggle" aria-label="Open menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<!-- Scroll To Top Button -->
<button id="scroll-top-btn" class="scroll-top-btn" aria-label="Scroll to top" title="Back to top">
  <i class="bi bi-chevron-up"></i>
</button>
