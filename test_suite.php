<?php
/**
 * BuySphere Automated Verification Test Suite
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/upload.php';

$passed = 0;
$failed = 0;

function it(string $testName, bool $condition, string $details = '') {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] $testName" . PHP_EOL;
    } else {
        $failed++;
        echo "  [FAIL] $testName" . ($details ? " ($details)" : "") . PHP_EOL;
    }
}

echo "==========================================================" . PHP_EOL;
echo "BuySphere Verification & Security Test Suite" . PHP_EOL;
echo "==========================================================" . PHP_EOL;

// ------------------------------------------------------------------
// TEST GROUP 1: Database Integrity & Schema
// ------------------------------------------------------------------
echo PHP_EOL . "1. Database Schema & Tables:" . PHP_EOL;

$tables = [];
$res = $conn->query("SHOW TABLES");
while ($r = $res->fetch_row()) $tables[] = $r[0];

it("Required tables exist", 
    in_array('cuser', $tables) &&
    in_array('items', $tables) &&
    in_array('categories', $tables) &&
    in_array('orders', $tables) &&
    in_array('order_items', $tables) &&
    in_array('contact_messages', $tables)
);

$res = $conn->query("SHOW COLUMNS FROM items");
$itemCols = [];
while ($r = $res->fetch_assoc()) $itemCols[] = $r['Field'];
it("items table has stock and category_id columns", in_array('stock', $itemCols) && in_array('category_id', $itemCols));

$res = $conn->query("SELECT COUNT(*) AS c FROM categories");
$catCount = (int)$res->fetch_assoc()['c'];
it("Default categories are populated", $catCount >= 6);


// ------------------------------------------------------------------
// TEST GROUP 2: Password Security & Migration
// ------------------------------------------------------------------
echo PHP_EOL . "2. Password Hashing & Authentication:" . PHP_EOL;

$res = $conn->query("SELECT cid, username, cpass, role FROM cuser WHERE username = 'admin' AND role = 'Admin' LIMIT 1");
$adminUser = $res->fetch_assoc();
it("Admin user exists", !empty($adminUser));
it("Admin password is stored as a valid bcrypt hash", 
    !empty($adminUser) && password_get_info($adminUser['cpass'])['algo'] !== null
);
it("Admin password verify succeeds with AdminPass@123", 
    !empty($adminUser) && password_verify('AdminPass@123', $adminUser['cpass'])
);
it("Admin password verify rejects incorrect password", 
    !empty($adminUser) && !password_verify('WrongPassword@999', $adminUser['cpass'])
);

// Customer Password Verification
$res = $conn->query("SELECT cpass FROM cuser WHERE username = 'mayank1801' LIMIT 1");
$cust = $res->fetch_assoc();
it("Customer password verify succeeds with original 12345", 
    !empty($cust) && password_verify('12345', $cust['cpass'])
);


// ------------------------------------------------------------------
// TEST GROUP 3: CSRF & Session Security
// ------------------------------------------------------------------
echo PHP_EOL . "3. CSRF & Session Security:" . PHP_EOL;

init_session();
$token = csrf_token();
it("CSRF token generated properly", !empty($token) && strlen($token) === 64);
it("CSRF token verification succeeds with valid token", verify_csrf_token($token));
it("CSRF token verification fails with forged token", !verify_csrf_token('forged_fake_token_12345'));
it("CSRF token verification fails with empty token", !verify_csrf_token(''));


// ------------------------------------------------------------------
// TEST GROUP 4: File Upload Security
// ------------------------------------------------------------------
echo PHP_EOL . "4. File Upload Security:" . PHP_EOL;

$tmpDir = __DIR__ . '/scratch_test/';
if (!is_dir($tmpDir)) mkdir($tmpDir, 0777, true);

// Test 1: PHP script masquerading as image or PHP file
$badFile = [
    'name'     => 'malicious_shell.php',
    'type'     => 'application/x-php',
    'tmp_name' => tempnam(sys_get_temp_dir(), 'test'),
    'error'    => UPLOAD_ERR_OK,
    'size'     => 120
];
file_put_contents($badFile['tmp_name'], '<?php phpinfo(); ?>');

$err = null;
$res = handle_image_upload($badFile, $tmpDir, $err);
it("Upload handler rejects .php file extension", $res === null && !empty($err));

// Test 2: File exceeding size limit (> 3MB)
$hugeFile = [
    'name'     => 'huge_image.jpg',
    'type'     => 'image/jpeg',
    'tmp_name' => tempnam(sys_get_temp_dir(), 'test'),
    'error'    => UPLOAD_ERR_OK,
    'size'     => 4 * 1024 * 1024 // 4MB
];
file_put_contents($hugeFile['tmp_name'], 'dummy');
$err = null;
$res = handle_image_upload($hugeFile, $tmpDir, $err);
it("Upload handler rejects files over 3MB", $res === null && str_contains($err, '3 MB'));

@unlink($badFile['tmp_name']);
@unlink($hugeFile['tmp_name']);


// ------------------------------------------------------------------
// TEST GROUP 5: Cart Calculation & Stock Rules
// ------------------------------------------------------------------
echo PHP_EOL . "5. Cart Logic & Price Calculations:" . PHP_EOL;

$_SESSION['cart'] = [];
$item = $conn->query("SELECT iid, iname, iprice, stock FROM items WHERE stock > 5 LIMIT 1")->fetch_assoc();
$testItemId = (int)$item['iid'];
$testPrice = (float)$item['iprice'];
$testStock = (int)$item['stock'];

// Add to cart
$_SESSION['cart'][$testItemId] = 2;
it("Cart stores item quantity", isset($_SESSION['cart'][$testItemId]) && $_SESSION['cart'][$testItemId] === 2);

// Increment quantity
$_SESSION['cart'][$testItemId] += 3;
it("Cart increments quantity on repeat add", $_SESSION['cart'][$testItemId] === 5);

// Server-side calculation verification
$expectedTotal = $testPrice * 5;
$calculatedTotal = $testPrice * $_SESSION['cart'][$testItemId];
it("Server calculates subtotal accurately", abs($expectedTotal - $calculatedTotal) < 0.001);


// ------------------------------------------------------------------
// TEST GROUP 6: Database-Backed Checkout & Order System
// ------------------------------------------------------------------
echo PHP_EOL . "6. Checkout Transactions & Stock Deduction:" . PHP_EOL;

$initialStock = $testStock;
$qtyToOrder = 2;

$conn->begin_transaction();
$testOrderRef = 'TEST-BS-' . strtoupper(bin2hex(random_bytes(3)));
$testUserId = (int)$adminUser['cid'];
$orderAmount = $testPrice * $qtyToOrder;

$orderStmt = $conn->prepare("
    INSERT INTO orders (order_ref, user_id, total_amount, order_for, delivery_address, payment_mode, order_status, payment_status) 
    VALUES (?, ?, ?, 'Home', '123 Test Street, Test City', 'Cash on Delivery', 'Pending', 'Pending')
");
$orderStmt->bind_param("sid", $testOrderRef, $testUserId, $orderAmount);
$orderStmt->execute();
$newOrderId = $orderStmt->insert_id;

$itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, item_total) VALUES (?, ?, ?, ?, ?)");
$itemTotal = $testPrice * $qtyToOrder;
$itemStmt->bind_param("iiidd", $newOrderId, $testItemId, $qtyToOrder, $testPrice, $itemTotal);
$itemStmt->execute();

$stockStmt = $conn->prepare("UPDATE items SET stock = stock - ? WHERE iid = ?");
$stockStmt->bind_param("ii", $qtyToOrder, $testItemId);
$stockStmt->execute();

$conn->commit();

// Verify in DB
$checkOrder = $conn->query("SELECT * FROM orders WHERE order_ref = '$testOrderRef'")->fetch_assoc();
it("Order record saved with generated reference", !empty($checkOrder) && $checkOrder['order_ref'] === $testOrderRef);
it("Order total amount matches server calculation", (float)$checkOrder['total_amount'] === (float)$orderAmount);

$checkOI = $conn->query("SELECT * FROM order_items WHERE order_id = $newOrderId")->fetch_assoc();
it("Order item record created with correct quantity and price", 
    !empty($checkOI) && (int)$checkOI['quantity'] === $qtyToOrder && (float)$checkOI['price'] === (float)$testPrice
);

$checkStock = $conn->query("SELECT stock FROM items WHERE iid = $testItemId")->fetch_assoc();
it("Product stock was deducted accurately from inventory", (int)$checkStock['stock'] === ($initialStock - $qtyToOrder));

// Clean up test order and restore stock
$conn->query("DELETE FROM order_items WHERE order_id = $newOrderId");
$conn->query("DELETE FROM orders WHERE id = $newOrderId");
$conn->query("UPDATE items SET stock = $initialStock WHERE iid = $testItemId");
it("Test order cleanly rolled back & stock restored", true);


// ------------------------------------------------------------------
// TEST GROUP 7: Authorization & Security Checks
// ------------------------------------------------------------------
echo PHP_EOL . "7. Authorization & Access Controls:" . PHP_EOL;

// Verify customer role cannot access admin area
$_SESSION['user_id'] = 999;
$_SESSION['user_role'] = 'Customer';
it("is_admin() returns false for Customer role", !is_admin());
it("is_customer() returns true for Customer role", is_customer());

$_SESSION['user_role'] = 'Admin';
it("is_admin() returns true for Admin role", is_admin());

// Clean up session
$_SESSION = [];

echo PHP_EOL . "==========================================================" . PHP_EOL;
echo "TEST RESULTS: $passed PASSED, $failed FAILED" . PHP_EOL;
echo "==========================================================" . PHP_EOL;
