<?php
require_once dirname(__DIR__) . "/config/db.php";
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['username']) && empty($_SESSION['adminusername'])) {
     header('Location: ../auth/login.php');
     exit;
}

// Handle "Add to Cart" functionality
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
     $item_id = intval($_POST['id']);
     $qty = intval($_POST['qty']);

     if ($item_id > 0 && $qty > 0) {
          if (!isset($_SESSION['cart'])) {
               $_SESSION['cart'] = [];
          }
          // Item quantity update ya assign karein
          $_SESSION['cart'][$item_id] = $qty;
     }
     header('Location: cart.php');
     exit;
}

$msg = '';
$mtype = '';

// Handle Checkout / Place Order functionality
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
     $address = htmlspecialchars($_POST['address'] ?? '');
     $order_for = htmlspecialchars($_POST['order_for'] ?? '');
     $payment_mode = htmlspecialchars($_POST['payment_mode'] ?? '');

     // Order database mein save karne ka code yahan aayega future mein.
     // Abhi ke liye order successful message dikhayenge aur cart khali kar denge.
     unset($_SESSION['cart']);

     $msg = "<strong>Order Confirmed!</strong> Your items will be delivered to your $order_for address.<br> Payment method selected: $payment_mode.";
     $mtype = "success";
}

$cartItems = $_SESSION['cart'] ?? [];
$totalAmount = 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Secure Checkout — BuySphere</title>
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
                    <h1>Secure Checkout</h1>
                    <p>Review your selected items and provide delivery details.</p>
               </div>
               <a href="../index.php" class="btn btn-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Continue Shopping
               </a>
          </div>

          <?php if ($msg): ?>
               <div class="alert alert-<?= $mtype ?>">
                    <i class="bi bi-check-circle-fill"></i>
                    <div><?= $msg ?></div>
               </div>
          <?php endif; ?>

          <?php if (empty($cartItems)): ?>
               <?php if (!$msg): ?>
                    <div class="empty-state">
                         <i class="bi bi-cart-x"></i>
                         <p>Your cart is currently empty. <a href="../index.php">Browse store →</a></p>
                    </div>
               <?php endif; ?>
          <?php else: ?>
               <div class="purchase-layout">
                    <!-- Left Side: Order Items -->
                    <div>
                         <h3 style="margin-bottom: 16px;">Items in your Cart</h3>
                         <div class="table-wrap">
                              <table>
                                   <thead>
                                        <tr>
                                             <th>Product</th>
                                             <th>Price</th>
                                             <th>Qty</th>
                                             <th>Total</th>
                                        </tr>
                                   </thead>
                                   <tbody>
                                        <?php
                                        foreach ($cartItems as $itemId => $qty) {
                                             $res = mysqli_query($conn, "SELECT * FROM items WHERE iid = $itemId");
                                             if ($row = mysqli_fetch_assoc($res)) {
                                                  $itemTotal = floatval($row['iprice']) * $qty;
                                                  $totalAmount += $itemTotal;
                                        ?>
                                                  <tr>
                                                       <td><strong><?= htmlspecialchars($row['iname']) ?></strong></td>
                                                       <td>₹ <?= number_format((float)$row['iprice'], 2) ?></td>
                                                       <td><?= htmlspecialchars($qty) ?></td>
                                                       <td style="font-weight:700; color:var(--indigo);">₹ <?= number_format($itemTotal, 2) ?></td>
                                                  </tr>
                                        <?php
                                             }
                                        }
                                        ?>
                                   </tbody>
                              </table>
                         </div>
                    </div>

                    <!-- Right Side: Delivery Details Form -->
                    <div class="order-box">
                         <h3>Delivery Details</h3>
                         <form action="cart.php" method="post" style="box-shadow:none; padding:0; margin:0; max-width:none;">
                              <input type="hidden" name="action" value="checkout">

                              <div class="form-group">
                                   <label><i class="bi bi-building"></i> Order For:</label>
                                   <select name="order_for" required>
                                        <option value="Home">Home (All day delivery)</option>
                                        <option value="Office">Office / Work (10 AM - 6 PM)</option>
                                        <option value="Other">Other</option>
                                   </select>
                              </div>

                              <div class="form-group">
                                   <label><i class="bi bi-geo-alt"></i> Complete Address:</label>
                                   <textarea name="address" placeholder="Enter Flat No, Street name, City, Pincode" required style="min-height:80px;"></textarea>
                              </div>

                              <div class="form-group">
                                   <label><i class="bi bi-credit-card"></i> Payment Mode:</label>
                                   <select name="payment_mode" required>
                                        <option value="Cash on Delivery">Cash on Delivery (COD)</option>
                                        <option value="Credit / Debit Card">Credit / Debit Card</option>
                                        <option value="UPI">UPI Payment</option>
                                   </select>
                              </div>

                              <div class="total-row" style="margin-top:20px;">
                                   <span class="label">Amount Payable:</span>
                                   <span class="amount">₹ <?= number_format($totalAmount, 2) ?></span>
                              </div>

                              <button type="submit" class="btn btn-primary btn-full btn-lg">
                                   <i class="bi bi-check-circle"></i> Confirm Order
                              </button>
                         </form>
                    </div>
               </div>
          <?php endif; ?>
     </div>

     <?php include '../includes/footer.php'; ?>
</body>

</html>