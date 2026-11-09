<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_login();

$user = current_user();
$orderRef = trim($_GET['ref'] ?? '');
$justPlaced = isset($_GET['placed']);

if (empty($orderRef)) {
    header("Location: orders.php");
    exit;
}

// Fetch order
$stmt = $conn->prepare("
    SELECT o.*, u.cname AS customer_name, u.cemail AS customer_email, u.cnum AS customer_phone 
    FROM orders o 
    JOIN cuser u ON o.user_id = u.cid 
    WHERE o.order_ref = ? 
    LIMIT 1
");
$stmt->bind_param("s", $orderRef);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header("Location: orders.php");
    exit;
}

// Authorization check: Customer can only view their own order
if (!is_admin() && (int)$order['user_id'] !== (int)$user['id']) {
    http_response_code(403);
    die("Access Denied: You do not have permission to view this order.");
}

// Fetch Order Items
$itemsStmt = $conn->prepare("
    SELECT oi.*, i.iname, i.img 
    FROM order_items oi 
    JOIN items i ON oi.product_id = i.iid 
    WHERE oi.order_id = ?
");
$itemsStmt->bind_param("i", $order['id']);
$itemsStmt->execute();
$itemsRes = $itemsStmt->get_result();
$orderItems = [];
while ($row = $itemsRes->fetch_assoc()) {
    $orderItems[] = $row;
}

$statusClasses = [
    'Pending'    => 'chip-amber',
    'Processing' => 'chip-indigo',
    'Shipped'    => 'chip-indigo',
    'Delivered'  => 'chip-green',
    'Cancelled'  => 'chip-red'
];
$badgeClass = $statusClasses[$order['order_status']] ?? 'chip-indigo';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order <?= htmlspecialchars($order['order_ref']) ?> — BuySphere</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
  <style>
    .invoice-card {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 32px;
      margin-top: 24px;
      box-shadow: var(--shadow-sm);
    }
    .invoice-meta-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
      margin-top: 24px;
      padding-top: 24px;
      border-top: 1px solid var(--border);
    }
    .meta-box h4 {
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--text-3);
      margin-bottom: 6px;
    }
    .meta-box p {
      margin: 0;
      color: var(--text-1);
      font-weight: 500;
      font-size: 0.95rem;
    }
    @media print {
      .navbar, footer, .btn-no-print { display: none !important; }
      body { background: #fff !important; }
      .invoice-card { border: none !important; box-shadow: none !important; }
    }
  </style>
</head>

<body>
  <?php include '../includes/header.php'; ?>

  <div class="container">
    <?php if ($justPlaced): ?>
      <div class="alert alert-success" style="margin-top: 24px;">
        <i class="bi bi-check-circle-fill" style="font-size:1.5rem;"></i>
        <div>
          <h3 style="margin:0 0 4px;font-size:1.15rem;">Thank you! Your order has been placed successfully.</h3>
          <p style="margin:0;font-size:0.9rem;">Your order reference is <strong><?= htmlspecialchars($order['order_ref']) ?></strong>. We will notify you once your order is processed.</p>
        </div>
      </div>
    <?php endif; ?>

    <div class="page-header" style="margin-top:20px;">
      <div>
        <h1>Order Invoice</h1>
        <p>Reference: <code><?= htmlspecialchars($order['order_ref']) ?></code></p>
      </div>
      <div class="btn-no-print" style="display:flex;gap:8px;">
        <?php if (is_admin()): ?>
          <a href="../admin/orders.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> All Orders</a>
        <?php else: ?>
          <a href="orders.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> My Orders</a>
        <?php endif; ?>
        <button onclick="window.print();" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print Invoice</button>
      </div>
    </div>

    <div class="invoice-card">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;">
        <div>
          <div style="font-size:1.5rem;font-weight:800;color:var(--text-1);margin-bottom:4px;">
            Buy<span style="color:var(--indigo);">Sphere</span>
          </div>
          <p style="margin:0;font-size:0.85rem;color:var(--text-3);">Official Purchase Receipt</p>
        </div>
        <div style="text-align:right;">
          <span class="chip <?= $badgeClass ?>" style="font-size:0.85rem;padding:6px 12px;font-weight:600;">
            Status: <?= htmlspecialchars($order['order_status']) ?>
          </span>
          <div style="font-size:0.85rem;color:var(--text-3);margin-top:6px;">
            Date: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
          </div>
        </div>
      </div>

      <div class="invoice-meta-grid">
        <div class="meta-box">
          <h4>Customer</h4>
          <p><?= htmlspecialchars($order['customer_name']) ?></p>
          <div style="font-size:0.85rem;color:var(--text-2);"><?= htmlspecialchars($order['customer_email']) ?></div>
          <?php if (!empty($order['customer_phone'])): ?>
            <div style="font-size:0.85rem;color:var(--text-2);"><?= htmlspecialchars($order['customer_phone']) ?></div>
          <?php endif; ?>
        </div>
        <div class="meta-box">
          <h4>Shipping Address</h4>
          <p style="white-space:pre-line;"><?= htmlspecialchars($order['delivery_address']) ?></p>
          <div style="font-size:0.85rem;color:var(--text-3);margin-top:4px;">Location: <?= htmlspecialchars($order['order_for']) ?></div>
        </div>
        <div class="meta-box">
          <h4>Payment Method</h4>
          <p><?= htmlspecialchars($order['payment_mode']) ?></p>
          <div style="font-size:0.85rem;color:var(--text-3);margin-top:4px;">
            Payment: <span class="chip <?= $order['payment_status'] === 'Paid' ? 'chip-green' : 'chip-amber' ?>"><?= htmlspecialchars($order['payment_status']) ?></span>
          </div>
        </div>
        <div class="meta-box">
          <h4>Grand Total</h4>
          <p style="font-size:1.4rem;color:var(--indigo);font-weight:800;">₹ <?= number_format((float)$order['total_amount'], 2) ?></p>
        </div>
      </div>

      <div style="margin-top:32px;">
        <h3 style="margin-bottom:14px;font-size:1.1rem;">Purchased Items</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Item</th>
                <th>Price</th>
                <th style="text-align:center;">Quantity</th>
                <th style="text-align:right;">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orderItems as $item): ?>
                <?php
                $imgName = $item['img'] ?? '';
                if (filter_var($imgName, FILTER_VALIDATE_URL)) {
                    $src = htmlspecialchars($imgName);
                } else {
                    $imgFile = dirname(__DIR__) . '/uploads/' . $imgName;
                    $src = (!empty($imgName) && file_exists($imgFile))
                        ? '../uploads/' . htmlspecialchars($imgName)
                        : 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=80&q=80';
                }
                ?>
                <tr>
                  <td>
                    <div style="display:flex;align-items:center;gap:12px;">
                      <img src="<?= $src ?>" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                      <strong><?= htmlspecialchars($item['iname']) ?></strong>
                    </div>
                  </td>
                  <td>₹ <?= number_format((float)$item['price'], 2) ?></td>
                  <td style="text-align:center;"><?= (int)$item['quantity'] ?></td>
                  <td style="text-align:right;font-weight:700;color:var(--indigo);">₹ <?= number_format((float)$item['item_total'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" style="text-align:right;font-weight:700;padding:16px;">Total Paid / Payable:</td>
                <td style="text-align:right;font-weight:800;font-size:1.2rem;color:var(--indigo);padding:16px;">₹ <?= number_format((float)$order['total_amount'], 2) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>

  <?php include '../includes/footer.php'; ?>
</body>

</html>

