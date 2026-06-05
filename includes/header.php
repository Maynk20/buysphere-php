<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
$sn = $_SERVER['SCRIPT_NAME'];
$bp = (strpos($sn, '/items/') !== false || strpos($sn, '/auth/') !== false || strpos($sn, '/admin/') !== false) ? '../' : './';

$isCustomer = !empty($_SESSION['username']) || !empty($_COOKIE['username']);
$isAdmin = !empty($_SESSION['adminusername']) || !empty($_COOKIE['adminusername']);
$isLoggedIn = $isCustomer || $isAdmin;

$displayUser = '';
if ($isAdmin) $displayUser = htmlspecialchars($_SESSION['adminusername'] ?? $_COOKIE['adminusername'] ?? 'Admin');
elseif ($isCustomer) $displayUser = htmlspecialchars($_SESSION['username'] ?? $_COOKIE['username'] ?? 'User');

$isHome = basename($sn) === 'index.php';

// Cart count
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
  $cartCount = array_sum($_SESSION['cart']);
}
$cartCountDisplay = $cartCount > 99 ? '99+' : $cartCount;
$cartPath = $bp . 'items/cart.php';
?>
<nav class="navbar" id="main-navbar">
  <div class="navbar-container">
    <a href="<?= $bp ?>index.php" class="navbar-brand">
      Buy<span style="color:var(--indigo)">Sphere</span><span class="brand-dot"></span>
    </a>

    <ul class="navbar-menu" id="nav-menu">
      <li class="navbar-item <?= $isHome ? 'active' : '' ?>">
        <a href="<?= $bp ?>/../index.php"><i class="bi bi-grid-3x3-gap"></i> Store</a>
      </li>
      <li class="navbar-item <?= basename($sn) === 'about.php' ? 'active' : '' ?>">
        <a href="<?= $bp ?>about.php"><i class="bi bi-info-circle"></i> About Us</a>
      </li>
      <li class="navbar-item <?= basename($sn) === 'contact.php' ? 'active' : '' ?>">
        <a href="<?= $bp ?>contact.php"><i class="bi bi-question-circle-fill"></i> Help</a>
      </li>
    </ul>

    <div class="navbar-auth" id="nav-auth">
      <?php if ($isLoggedIn): ?>
        <span class="navbar-user">
          <i class="bi bi-person-circle"></i>&nbsp;<?= $displayUser ?>
        </span>
        <!-- Cart Icon -->
        <a href="<?= $cartPath ?>" class="cart-icon-btn" id="cart-nav-btn" title="My Cart" aria-label="View cart">
          <i class="bi bi-cart3"></i>
          <?php if ($cartCount > 0): ?>
            <span class="cart-badge" id="cart-badge"><?= $cartCountDisplay ?></span>
          <?php else: ?>
            <span class="cart-badge cart-badge-empty" id="cart-badge">0</span>
          <?php endif; ?>
        </a>
        <a href="<?= $bp ?>auth/logout.php" class="btn btn-secondary btn-sm">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      <?php else: ?>
        <a href="<?= $bp ?>auth/login.php" class="btn btn-ghost btn-sm">Login</a>
        <a href="<?= $bp ?>customerreg.php" class="btn btn-primary btn-sm">
          <i class="bi bi-person-plus"></i> Register
        </a>
      <?php endif; ?>
    </div>

    <button class="nav-toggle" id="nav-toggle" aria-label="Open menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<!-- Scroll To Top Button -->
<button id="scroll-top-btn" class="scroll-top-btn" aria-label="Scroll to top" title="Back to top">
  <i class="bi bi-chevron-up"></i>
</button>
