<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

init_session();

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$msg = '';
$mtype = '';

// Handle Cart Actions (Add, Update, Remove, Clear)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Verify CSRF token on all POST actions
    if (!verify_csrf_token()) {
        $msg = 'Your session has expired. Please try again.';
        $mtype = 'danger';
    } elseif ($action === 'add') {
        $itemId = intval($_POST['id'] ?? 0);
        $qty    = max(1, intval($_POST['qty'] ?? 1));

        if ($itemId > 0) {
            $stmt = $conn->prepare("SELECT iid, iname, stock FROM items WHERE iid = ? LIMIT 1");
            $stmt->bind_param("i", $itemId);
            $stmt->execute();
            $item = $stmt->get_result()->fetch_assoc();

            if ($item) {
                $availableStock = intval($item['stock']);
                if ($availableStock <= 0) {
                    $msg = 'Sorry, "' . htmlspecialchars($item['iname']) . '" is currently out of stock.';
                    $mtype = 'danger';
                } else {
                    $currentQty = $_SESSION['cart'][$itemId] ?? 0;
                    $newQty = $currentQty + $qty;
                    if ($newQty > $availableStock) {
                        $newQty = $availableStock;
                        $msg = 'Requested quantity adjusted to maximum available stock (' . $availableStock . ').';
                        $mtype = 'warning';
                    }
                    $_SESSION['cart'][$itemId] = $newQty;
                    header('Location: cart.php');
                    exit;
                }
            }
        }
    } elseif ($action === 'update') {
        $itemId = intval($_POST['id'] ?? 0);
        $qty    = intval($_POST['qty'] ?? 1);

        if ($itemId > 0) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$itemId]);
            } else {
                $stmt = $conn->prepare("SELECT stock FROM items WHERE iid = ? LIMIT 1");
                $stmt->bind_param("i", $itemId);
                $stmt->execute();
                $item = $stmt->get_result()->fetch_assoc();
                $maxStock = $item ? intval($item['stock']) : 0;

                if ($maxStock <= 0) {
                    unset($_SESSION['cart'][$itemId]);
                } else {
                    $_SESSION['cart'][$itemId] = min($qty, $maxStock);
                }
            }
        }
        header('Location: cart.php');
        exit;
    } elseif ($action === 'remove') {
        $itemId = intval($_POST['id'] ?? 0);
        if ($itemId > 0 && isset($_SESSION['cart'][$itemId])) {
            unset($_SESSION['cart'][$itemId]);
        }
        header('Location: cart.php');
        exit;
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        header('Location: cart.php');
        exit;
    } elseif ($action === 'checkout') {
        if (!is_logged_in()) {
            header('Location: ../auth/login.php?redirect=' . urlencode('items/cart.php'));
            exit;
        }

        if (empty($_SESSION['cart'])) {
            $msg = 'Your cart is empty. Add items before checking out.';
            $mtype = 'danger';
        } else {
            $orderFor     = trim($_POST['order_for'] ?? 'Home');
            $address      = trim($_POST['address'] ?? '');
            $paymentMode  = trim($_POST['payment_mode'] ?? 'Cash on Delivery');
            $user         = current_user();
            $userId       = $user['id'];

            if (empty($address)) {
                $msg = 'Please provide a valid delivery address.';
                $mtype = 'danger';
            } else {
                // Begin Transaction for atomic checkout
                $conn->begin_transaction();
                try {
                    $itemIds = array_keys($_SESSION['cart']);
                    $inClause = implode(',', array_map('intval', $itemIds));
                    $res = $conn->query("SELECT iid, iname, iprice, stock FROM items WHERE iid IN ($inClause) FOR UPDATE");

                    $dbItems = [];
                    while ($r = $res->fetch_assoc()) {
                        $dbItems[$r['iid']] = $r;
                    }

                    $orderItemsToSave = [];
                    $grandTotal = 0.0;

                    foreach ($_SESSION['cart'] as $id => $qty) {
                        if (!isset($dbItems[$id])) {
                            throw new Exception("One of your selected products is no longer available.");
                        }

                        $item = $dbItems[$id];
                        $stock = intval($item['stock']);

                        if ($stock < $qty) {
                            throw new Exception("Insufficient stock for \"" . $item['iname'] . "\". Only $stock remaining.");
                        }

                        $unitPrice = floatval($item['iprice']);
                        $itemTotal = $unitPrice * $qty;
                        $grandTotal += $itemTotal;

                        $orderItemsToSave[] = [
                            'product_id' => $id,
                            'quantity'   => $qty,
                            'price'      => $unitPrice,
                            'item_total' => $itemTotal
                        ];
                    }

                    // Generate Order Reference
                    $orderRef = 'BS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
                    $orderStatus = 'Pending';
                    $paymentStatus = ($paymentMode === 'Cash on Delivery') ? 'Pending' : 'Paid';

                    $orderStmt = $conn->prepare("
                        INSERT INTO orders (order_ref, user_id, total_amount, order_for, delivery_address, payment_mode, order_status, payment_status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $orderStmt->bind_param("sidsssss", $orderRef, $userId, $grandTotal, $orderFor, $address, $paymentMode, $orderStatus, $paymentStatus);
                    $orderStmt->execute();
                    $orderId = $orderStmt->insert_id;

                    // Insert Order Items and Deduct Stock
                    $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, item_total) VALUES (?, ?, ?, ?, ?)");
                    $stockStmt = $conn->prepare("UPDATE items SET stock = stock - ? WHERE iid = ?");

                    foreach ($orderItemsToSave as $oi) {
                        $itemStmt->bind_param("iiidd", $orderId, $oi['product_id'], $oi['quantity'], $oi['price'], $oi['item_total']);
                        $itemStmt->execute();

                        $stockStmt->bind_param("ii", $oi['quantity'], $oi['product_id']);
                        $stockStmt->execute();
                    }

                    // Commit Transaction
                    $conn->commit();

                    // Clear Cart
                    unset($_SESSION['cart']);

                    // Redirect to genuine Order Confirmation
                    header("Location: order_detail.php?ref=" . urlencode($orderRef) . "&placed=1");
                    exit;

                } catch (Exception $e) {
                    $conn->rollback();
                    $msg = 'Checkout could not be processed: ' . $e->getMessage();
                    $mtype = 'danger';
                }
            }
        }
    }
}

// Fetch all cart items efficiently in a single query
$cartProducts = [];
$totalAmount = 0.0;

if (!empty($_SESSION['cart'])) {
    $cartIds = array_keys($_SESSION['cart']);
    $inClause = implode(',', array_map('intval', $cartIds));
    $result = $conn->query("SELECT iid, iname, iprice, img, stock FROM items WHERE iid IN ($inClause)");

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $itemId = (int)$row['iid'];
            $qty = (int)$_SESSION['cart'][$itemId];
            $availableStock = (int)$row['stock'];

            // Adjust quantity if stock was reduced
            if ($availableStock <= 0) {
                unset($_SESSION['cart'][$itemId]);
                continue;
            } elseif ($qty > $availableStock) {
                $qty = $availableStock;
                $_SESSION['cart'][$itemId] = $qty;
            }

            $price = floatval($row['iprice']);
            $subtotal = $price * $qty;
            $totalAmount += $subtotal;

            $row['cart_qty'] = $qty;
            $row['subtotal'] = $subtotal;
            $cartProducts[] = $row;
        }
    }
}

// Prefill user profile address if available
$userAddress = '';
if (is_logged_in()) {
    $cUser = current_user();
    $uStmt = $conn->prepare("SELECT caddress FROM cuser WHERE cid = ? LIMIT 1");
    $uStmt->bind_param("i", $cUser['id']);
    $uStmt->execute();
    $uRes = $uStmt->get_result()->fetch_assoc();
    $userAddress = $uRes['caddress'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shopping Cart & Checkout — BuySphere</title>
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
        <h1>Shopping Bag & Checkout</h1>
        <p>Review items, adjust quantities, and complete your purchase securely.</p>
      </div>
      <div style="display:flex;gap:8px;">
        <a href="../index.php" class="btn btn-secondary btn-sm">
          <i class="bi bi-arrow-left"></i> Continue Shopping
        </a>
        <?php if (!empty($cartProducts)): ?>
          <form action="cart.php" method="post" style="display:inline;margin:0;padding:0;background:none;box-shadow:none;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clear">
            <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('Clear all items from your cart?');">
              <i class="bi bi-trash"></i> Clear Cart
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $mtype ?>">
        <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <div><?= $msg ?></div>
      </div>
    <?php endif; ?>

    <?php if (empty($cartProducts)): ?>
      <div class="empty-state">
        <i class="bi bi-cart-x"></i>
        <p>Your shopping cart is currently empty. <a href="../index.php">Explore store catalog →</a></p>
      </div>
    <?php else: ?>
      <div class="purchase-layout">
        <!-- Left Side: Order Items Table -->
        <div>
          <h3 style="margin-bottom: 16px;">Cart Items (<?= count($cartProducts) ?>)</h3>
          <div class="table-wrap">
            <div class="table-scroll">
              <table>
                <thead>
                  <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th style="text-align:center;">Quantity</th>
                    <th>Subtotal</th>
                    <th style="text-align:center;">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($cartProducts as $p): ?>
                    <?php
                    $imgName = $p['img'] ?? '';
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
                          <img src="<?= $src ?>" alt="<?= htmlspecialchars($p['iname']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid var(--border);">
                          <div>
                            <strong><?= htmlspecialchars($p['iname']) ?></strong>
                            <div style="font-size:0.75rem;color:var(--text-3);">Stock remaining: <?= $p['stock'] ?></div>
                          </div>
                        </div>
                      </td>
                      <td>₹ <?= number_format((float)$p['iprice'], 2) ?></td>
                      <td style="text-align:center;">
                        <div style="display:inline-flex;align-items:center;gap:6px;">
                          <!-- Minus -->
                          <form action="cart.php" method="post" style="display:inline;margin:0;padding:0;background:none;box-shadow:none;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= $p['iid'] ?>">
                            <input type="hidden" name="qty" value="<?= $p['cart_qty'] - 1 ?>">
                            <button type="submit" class="counter-btn" style="width:28px;height:28px;font-size:14px;" title="Decrease quantity">−</button>
                          </form>

                          <span style="font-weight:600;min-width:24px;display:inline-block;text-align:center;"><?= $p['cart_qty'] ?></span>

                          <!-- Plus -->
                          <form action="cart.php" method="post" style="display:inline;margin:0;padding:0;background:none;box-shadow:none;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= $p['iid'] ?>">
                            <input type="hidden" name="qty" value="<?= $p['cart_qty'] + 1 ?>">
                            <button type="submit" class="counter-btn" style="width:28px;height:28px;font-size:14px;" <?= $p['cart_qty'] >= $p['stock'] ? 'disabled style="opacity:0.4;cursor:not-allowed;"' : '' ?> title="Increase quantity">+</button>
                          </form>
                        </div>
                      </td>
                      <td style="font-weight:700;color:var(--indigo);">₹ <?= number_format($p['subtotal'], 2) ?></td>
                      <td style="text-align:center;">
                        <form action="cart.php" method="post" style="display:inline;margin:0;padding:0;background:none;box-shadow:none;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="remove">
                          <input type="hidden" name="id" value="<?= $p['iid'] ?>">
                          <button type="submit" class="btn btn-danger btn-sm" title="Remove item" style="padding:4px 8px;">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Right Side: Delivery Details & Checkout -->
        <div class="order-box">
          <h3>Delivery &amp; Checkout</h3>

          <?php if (!is_logged_in()): ?>
            <div class="alert alert-warning" style="margin-top:12px;">
              <i class="bi bi-person-exclamation"></i>
              <div>Please sign in to your account to complete checkout and track your order.</div>
            </div>
            <a href="../auth/login.php?redirect=<?= urlencode('items/cart.php') ?>" class="btn btn-primary btn-full btn-lg" style="margin-top:12px;">
              <i class="bi bi-box-arrow-in-right"></i> Sign In to Complete Order
            </a>
            <div class="form-footer-link" style="margin-top:14px;">
              New customer? <a href="../customerreg.php">Register for free →</a>
            </div>
          <?php else: ?>
            <form action="cart.php" method="post" style="box-shadow:none; padding:0; margin:0; max-width:none;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="checkout">

              <div class="form-group">
                <label><i class="bi bi-building"></i> Delivery Location:</label>
                <select name="order_for" required>
                  <option value="Home">Home (All-day delivery)</option>
                  <option value="Office">Office / Workplace (10 AM - 6 PM)</option>
                  <option value="Other">Other Address</option>
                </select>
              </div>

              <div class="form-group">
                <label><i class="bi bi-geo-alt"></i> Complete Shipping Address:</label>
                <textarea name="address" placeholder="Flat / House No, Street name, City, State, Pincode" required style="min-height:80px;"><?= htmlspecialchars($userAddress) ?></textarea>
              </div>

              <div class="form-group">
                <label><i class="bi bi-credit-card"></i> Payment Method:</label>
                <select name="payment_mode" required>
                  <option value="Cash on Delivery">Cash on Delivery (COD)</option>
                  <option value="UPI">UPI Payment (GPay, PhonePe, Paytm)</option>
                  <option value="Credit / Debit Card">Credit / Debit Card</option>
                </select>
              </div>

              <div class="total-row" style="margin-top:20px;">
                <span class="label">Total Payable:</span>
                <span class="amount">₹ <?= number_format($totalAmount, 2) ?></span>
              </div>

              <button type="submit" class="btn btn-primary btn-full btn-lg">
                <i class="bi bi-shield-check"></i> Place Order Now
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <?php include '../includes/footer.php'; ?>
</body>

</html>
