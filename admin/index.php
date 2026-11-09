<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_admin();

$user = current_user();
$adminName = $user['name'] ?: $user['username'];

// Aggregate statistics
$statProducts = 0;
$statCustomers = 0;
$statOrders = 0;
$statRevenue = 0.0;

$pRes = $conn->query("SELECT COUNT(*) AS c FROM items");
if ($pRes) $statProducts = (int)$pRes->fetch_assoc()['c'];

$cRes = $conn->query("SELECT COUNT(*) AS c FROM cuser WHERE role = 'Customer'");
if ($cRes) $statCustomers = (int)$cRes->fetch_assoc()['c'];

$oRes = $conn->query("SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS rev FROM orders WHERE order_status != 'Cancelled'");
if ($oRes) {
    $row = $oRes->fetch_assoc();
    $statOrders = (int)$row['c'];
    $statRevenue = (float)$row['rev'];
}

// Fetch 5 most recent orders
$recentOrders = [];
$roRes = $conn->query("
    SELECT o.*, u.cname, u.cemail 
    FROM orders o 
    JOIN cuser u ON o.user_id = u.cid 
    ORDER BY o.id DESC 
    LIMIT 5
");
if ($roRes) {
    while ($r = $roRes->fetch_assoc()) {
        $recentOrders[] = $r;
    }
}

$statusClasses = [
    'Pending'    => 'chip-amber',
    'Processing' => 'chip-indigo',
    'Shipped'    => 'chip-indigo',
    'Delivered'  => 'chip-green',
    'Cancelled'  => 'chip-red'
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — BuySphere</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
  <style>
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
      margin-bottom: 28px;
    }
    .stat-card {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      box-shadow: var(--shadow-sm);
    }
    .stat-icon {
      width: 52px;
      height: 52px;
      border-radius: var(--radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
    }
    .stat-val {
      font-size: 1.6rem;
      font-weight: 800;
      color: var(--text-1);
      line-height: 1.2;
    }
    .stat-lbl {
      font-size: 0.85rem;
      color: var(--text-3);
      font-weight: 500;
    }
  </style>
</head>

<body>
  <?php include dirname(__DIR__) . '/includes/header.php'; ?>

  <div class="container">
    <div class="page-header">
      <div>
        <h1>Store Management Dashboard</h1>
        <p>Welcome back, <strong><?= htmlspecialchars($adminName) ?></strong> — overview of store operations and sales.</p>
      </div>
      <div style="display:flex;gap:8px;">
        <a href="../index.php" class="btn btn-secondary btn-sm">
          <i class="bi bi-shop"></i> View Storefront
        </a>
        <a href="regadmin.php" class="btn btn-primary btn-sm">
          <i class="bi bi-shield-plus"></i> New Admin
        </a>
      </div>
    </div>

    <!-- Live Statistics Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--indigo-light);color:var(--indigo);">
          <i class="bi bi-currency-rupee"></i>
        </div>
        <div>
          <div class="stat-val">₹ <?= number_format($statRevenue, 0) ?></div>
          <div class="stat-lbl">Total Net Sales</div>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon" style="background:var(--green-light);color:var(--green);">
          <i class="bi bi-bag-check"></i>
        </div>
        <div>
          <div class="stat-val"><?= $statOrders ?></div>
          <div class="stat-lbl">Total Orders Placed</div>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon" style="background:#eff6ff;color:#2563eb;">
          <i class="bi bi-box-seam"></i>
        </div>
        <div>
          <div class="stat-val"><?= $statProducts ?></div>
          <div class="stat-lbl">Active Products</div>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon" style="background:var(--amber-light);color:var(--amber);">
          <i class="bi bi-people"></i>
        </div>
        <div>
          <div class="stat-val"><?= $statCustomers ?></div>
          <div class="stat-lbl">Registered Customers</div>
        </div>
      </div>
    </div>

    <!-- Quick Management Sections -->
    <div class="admin-grid" style="margin-bottom:32px;">
      <!-- Product Management -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div class="admin-card-icon indigo"><i class="bi bi-box-seam"></i></div>
          <div>
            <h3>Inventory &amp; Products</h3>
            <p style="font-size:.8rem;margin:0;">Publish, update stock, and manage catalog</p>
          </div>
        </div>
        <ul class="admin-links">
          <li>
            <a href="itemreg.php">
              <span><i class="bi bi-plus-circle" style="margin-right:8px;"></i>Add New Product</span>
              <i class="bi bi-chevron-right link-arrow"></i>
            </a>
          </li>
          <li>
            <a href="irecord.php">
              <span><i class="bi bi-table" style="margin-right:8px;"></i>Inventory Listing (<?= $statProducts ?>)</span>
              <i class="bi bi-chevron-right link-arrow"></i>
            </a>
          </li>
          <li>
            <a href="seed_items.php">
              <span><i class="bi bi-magic" style="margin-right:8px;"></i>Sample Data Generator</span>
              <i class="bi bi-chevron-right link-arrow"></i>
            </a>
          </li>
        </ul>
      </div>

      <!-- Orders & Customer Management -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div class="admin-card-icon amber"><i class="bi bi-cart-check"></i></div>
          <div>
            <h3>Sales &amp; Users</h3>
            <p style="font-size:.8rem;margin:0;">Fulfill orders and manage accounts</p>
          </div>
        </div>
        <ul class="admin-links">
          <li>
            <a href="orders.php">
              <span><i class="bi bi-receipt" style="margin-right:8px;"></i>Customer Orders (<?= $statOrders ?>)</span>
              <i class="bi bi-chevron-right link-arrow"></i>
            </a>
          </li>
          <li>
            <a href="customer_records.php">
              <span><i class="bi bi-people" style="margin-right:8px;"></i>Customer Directory (<?= $statCustomers ?>)</span>
              <i class="bi bi-chevron-right link-arrow"></i>
            </a>
          </li>
          <li>
            <a href="regadmin.php">
              <span><i class="bi bi-shield-lock" style="margin-right:8px;"></i>Register New Admin</span>
              <i class="bi bi-chevron-right link-arrow"></i>
            </a>
          </li>
        </ul>
      </div>
    </div>

    <!-- Recent Orders Table -->
    <div style="margin-top:20px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <h3 style="margin:0;"><i class="bi bi-clock-history"></i> Recent Store Orders</h3>
        <a href="orders.php" class="btn btn-secondary btn-sm">View All Orders →</a>
      </div>

      <div class="table-wrap">
        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Order Ref</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th style="text-align:right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recentOrders)): ?>
                <tr>
                  <td colspan="7" class="text-center" style="padding:32px;color:var(--text-3);">
                    No orders have been placed yet.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($recentOrders as $ro): ?>
                  <?php $badge = $statusClasses[$ro['order_status']] ?? 'chip-indigo'; ?>
                  <tr>
                    <td><strong><code><?= htmlspecialchars($ro['order_ref']) ?></code></strong></td>
                    <td>
                      <strong><?= htmlspecialchars($ro['cname']) ?></strong>
                      <div style="font-size:0.75rem;color:var(--text-3);"><?= htmlspecialchars($ro['cemail']) ?></div>
                    </td>
                    <td><?= date('d M Y, h:i A', strtotime($ro['created_at'])) ?></td>
                    <td style="font-weight:700;color:var(--indigo);">₹ <?= number_format((float)$ro['total_amount'], 2) ?></td>
                    <td><span style="font-size:0.85rem;"><?= htmlspecialchars($ro['payment_mode']) ?></span></td>
                    <td><span class="chip <?= $badge ?>"><?= htmlspecialchars($ro['order_status']) ?></span></td>
                    <td style="text-align:right;">
                      <a href="../items/order_detail.php?ref=<?= urlencode($ro['order_ref']) ?>" class="btn btn-secondary btn-sm">
                        <i class="bi bi-eye"></i> Details
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>

</html>
