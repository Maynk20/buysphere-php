<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_admin();

$msg = '';
$mtype = '';

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $msg = 'Invalid security session token. Please try again.';
        $mtype = 'danger';
    } else {
        $orderId = intval($_POST['order_id'] ?? 0);
        $newStatus = trim($_POST['order_status'] ?? '');
        $newPayStatus = trim($_POST['payment_status'] ?? '');

        $allowedStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
        $allowedPayStatuses = ['Pending', 'Paid', 'Failed'];

        if ($orderId > 0 && in_array($newStatus, $allowedStatuses, true) && in_array($newPayStatus, $allowedPayStatuses, true)) {
            $stmt = $conn->prepare("UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?");
            $stmt->bind_param("ssi", $newStatus, $newPayStatus, $orderId);
            if ($stmt->execute()) {
                $msg = "Order #$orderId status updated successfully.";
                $mtype = 'success';
            } else {
                $msg = 'Failed to update order status.';
                $mtype = 'danger';
            }
        }
    }
}

// Filter by status if specified
$filter = trim($_GET['status'] ?? '');
$sql = "
    SELECT o.*, u.cname, u.cemail, u.cnum, COUNT(oi.id) AS item_count 
    FROM orders o 
    JOIN cuser u ON o.user_id = u.cid 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
";
if (!empty($filter)) {
    $sql .= " WHERE o.order_status = ? ";
}
$sql .= " GROUP BY o.id ORDER BY o.id DESC ";

$stmt = $conn->prepare($sql);
if (!empty($filter)) {
    $stmt->bind_param("s", $filter);
}
$stmt->execute();
$orders = $stmt->get_result();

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
  <title>Manage Orders — BuySphere Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include dirname(__DIR__) . '/includes/header.php'; ?>

  <div class="container">
    <div class="page-header">
      <div>
        <h1>Store Orders</h1>
        <p>Monitor customer purchases, update delivery status, and verify payments.</p>
      </div>
      <div style="display:flex;gap:8px;">
        <a href="index.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> Dashboard</a>
      </div>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $mtype ?>">
        <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <div><?= $msg ?></div>
      </div>
    <?php endif; ?>

    <!-- Status Filters -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;">
      <a href="orders.php" class="btn <?= empty($filter) ? 'btn-primary' : 'btn-secondary' ?> btn-sm">All Orders</a>
      <a href="orders.php?status=Pending" class="btn <?= $filter==='Pending' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Pending</a>
      <a href="orders.php?status=Processing" class="btn <?= $filter==='Processing' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Processing</a>
      <a href="orders.php?status=Shipped" class="btn <?= $filter==='Shipped' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Shipped</a>
      <a href="orders.php?status=Delivered" class="btn <?= $filter==='Delivered' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Delivered</a>
      <a href="orders.php?status=Cancelled" class="btn <?= $filter==='Cancelled' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Cancelled</a>
    </div>

    <div class="table-wrap">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Order Ref</th>
              <th>Customer</th>
              <th>Date</th>
              <th>Items</th>
              <th>Amount</th>
              <th>Payment</th>
              <th>Order Status</th>
              <th>Update Status</th>
              <th style="text-align:right;">Invoice</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($orders->num_rows === 0): ?>
              <tr>
                <td colspan="9" class="text-center" style="padding:48px;color:var(--text-3);">
                  No orders found matching the criteria.
                </td>
              </tr>
            <?php else: ?>
              <?php while ($o = $orders->fetch_assoc()): ?>
                <?php $badge = $statusClasses[$o['order_status']] ?? 'chip-indigo'; ?>
                <tr>
                  <td><strong><code><?= htmlspecialchars($o['order_ref']) ?></code></strong></td>
                  <td>
                    <strong><?= htmlspecialchars($o['cname']) ?></strong>
                    <div style="font-size:0.75rem;color:var(--text-3);"><?= htmlspecialchars($o['cemail']) ?></div>
                  </td>
                  <td><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></td>
                  <td><?= (int)$o['item_count'] ?> item(s)</td>
                  <td style="font-weight:700;color:var(--indigo);">₹ <?= number_format((float)$o['total_amount'], 2) ?></td>
                  <td>
                    <span style="font-size:0.85rem;"><?= htmlspecialchars($o['payment_mode']) ?></span>
                    <div>
                      <span class="chip <?= $o['payment_status'] === 'Paid' ? 'chip-green' : 'chip-amber' ?>" style="font-size:0.75rem;padding:2px 6px;">
                        <?= htmlspecialchars($o['payment_status']) ?>
                      </span>
                    </div>
                  </td>
                  <td>
                    <span class="chip <?= $badge ?>"><?= htmlspecialchars($o['order_status']) ?></span>
                  </td>
                  <td>
                    <form action="orders.php<?= !empty($filter) ? '?status=' . urlencode($filter) : '' ?>" method="post" style="display:flex;gap:4px;margin:0;padding:0;background:none;box-shadow:none;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                      <select name="order_status" style="padding:4px 8px;font-size:0.8rem;width:auto;">
                        <option value="Pending" <?= $o['order_status']==='Pending'?'selected':'' ?>>Pending</option>
                        <option value="Processing" <?= $o['order_status']==='Processing'?'selected':'' ?>>Processing</option>
                        <option value="Shipped" <?= $o['order_status']==='Shipped'?'selected':'' ?>>Shipped</option>
                        <option value="Delivered" <?= $o['order_status']==='Delivered'?'selected':'' ?>>Delivered</option>
                        <option value="Cancelled" <?= $o['order_status']==='Cancelled'?'selected':'' ?>>Cancelled</option>
                      </select>
                      <select name="payment_status" style="padding:4px 8px;font-size:0.8rem;width:auto;">
                        <option value="Pending" <?= $o['payment_status']==='Pending'?'selected':'' ?>>Pending</option>
                        <option value="Paid" <?= $o['payment_status']==='Paid'?'selected':'' ?>>Paid</option>
                        <option value="Failed" <?= $o['payment_status']==='Failed'?'selected':'' ?>>Failed</option>
                      </select>
                      <button type="submit" class="btn btn-secondary btn-sm" title="Save status" style="padding:4px 8px;">
                        <i class="bi bi-check"></i>
                      </button>
                    </form>
                  </td>
                  <td style="text-align:right;">
                    <a href="../items/order_detail.php?ref=<?= urlencode($o['order_ref']) ?>" class="btn btn-secondary btn-sm">
                      <i class="bi bi-eye"></i> View
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>

</html>

