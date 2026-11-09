<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_login();

$user = current_user();
$userId = (int)$user['id'];

// Fetch customer's orders
$stmt = $conn->prepare("
    SELECT o.*, COUNT(oi.id) AS total_items 
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.id DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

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
  <title>My Orders — BuySphere</title>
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
        <h1>My Order History</h1>
        <p>Track your past purchases, view order status, and download invoices.</p>
      </div>
      <a href="../index.php" class="btn btn-secondary btn-sm">
        <i class="bi bi-shop"></i> Continue Shopping
      </a>
    </div>

    <?php if ($result->num_rows === 0): ?>
      <div class="empty-state">
        <i class="bi bi-bag-x"></i>
        <p>You haven't placed any orders yet. <a href="../index.php">Browse our collection →</a></p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Order Ref</th>
                <th>Date</th>
                <th>Items</th>
                <th>Total</th>
                <th>Status</th>
                <th>Payment</th>
                <th style="text-align:right;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($order = $result->fetch_assoc()): ?>
                <?php $badge = $statusClasses[$order['order_status']] ?? 'chip-indigo'; ?>
                <tr>
                  <td><strong><code><?= htmlspecialchars($order['order_ref']) ?></code></strong></td>
                  <td><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></td>
                  <td><?= (int)$order['total_items'] ?> item(s)</td>
                  <td style="font-weight:700;color:var(--indigo);">₹ <?= number_format((float)$order['total_amount'], 2) ?></td>
                  <td>
                    <span class="chip <?= $badge ?>"><?= htmlspecialchars($order['order_status']) ?></span>
                  </td>
                  <td>
                    <span style="font-size:0.85rem;color:var(--text-2);"><?= htmlspecialchars($order['payment_mode']) ?></span>
                  </td>
                  <td style="text-align:right;">
                    <a href="order_detail.php?ref=<?= urlencode($order['order_ref']) ?>" class="btn btn-secondary btn-sm">
                      <i class="bi bi-receipt"></i> Details
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <?php include '../includes/footer.php'; ?>
</body>

</html>

