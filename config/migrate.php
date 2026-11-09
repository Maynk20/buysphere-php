<?php
/**
 * BuySphere Database Migration Runner
 * Safe, idempotent database schema updates and password hash migration.
 */

require_once __DIR__ . '/db.php';

echo "Running BuySphere Database Migrations..." . PHP_EOL;

// 1. Categories Table
$conn->query("CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 2. Add columns to items if not present
$itemsCols = [];
$res = $conn->query("SHOW COLUMNS FROM items");
while ($r = $res->fetch_assoc()) {
    $itemsCols[] = $r['Field'];
}

if (!in_array('stock', $itemsCols)) {
    $conn->query("ALTER TABLE items ADD COLUMN stock INT NOT NULL DEFAULT 50 AFTER icode");
    echo "Added stock column to items." . PHP_EOL;
}
if (!in_array('category_id', $itemsCols)) {
    $conn->query("ALTER TABLE items ADD COLUMN category_id INT NULL AFTER stock");
    echo "Added category_id column to items." . PHP_EOL;
}
if (!in_array('created_at', $itemsCols)) {
    $conn->query("ALTER TABLE items ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}
if (!in_array('updated_at', $itemsCols)) {
    $conn->query("ALTER TABLE items ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
}

// 3. Add columns to cuser if not present
$userCols = [];
$res = $conn->query("SHOW COLUMNS FROM cuser");
while ($r = $res->fetch_assoc()) {
    $userCols[] = $r['Field'];
}
if (!in_array('created_at', $userCols)) {
    $conn->query("ALTER TABLE cuser ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}
if (!in_array('updated_at', $userCols)) {
    $conn->query("ALTER TABLE cuser ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
}

// 4. Orders Table
$conn->query("CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(32) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  order_for VARCHAR(50) NOT NULL,
  delivery_address TEXT NOT NULL,
  payment_mode VARCHAR(50) NOT NULL,
  order_status ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending',
  payment_status ENUM('Pending', 'Paid', 'Failed') DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_orders_user (user_id),
  INDEX idx_orders_status (order_status),
  INDEX idx_orders_ref (order_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 5. Order Items Table
$conn->query("CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  item_total DECIMAL(10,2) NOT NULL,
  INDEX idx_oi_order (order_id),
  INDEX idx_oi_product (product_id),
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 6. Contact Messages Table
$conn->query("CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 7. Seed Initial Categories if empty
$catCheck = $conn->query("SELECT COUNT(*) AS c FROM categories")->fetch_assoc();
if ((int)$catCheck['c'] === 0) {
    $conn->query("INSERT IGNORE INTO categories (id, category_name, description) VALUES
    (1, 'Audio', 'Headphones, earbuds, speakers, and audio equipment'),
    (2, 'Peripherals', 'Keyboards, mice, and computer accessories'),
    (3, 'Electronics', 'Displays, cameras, tablets, and smart gadgets'),
    (4, 'Power & Accessories', 'High-speed chargers, cables, and power banks'),
    (5, 'Networking', 'High-speed routers and networking hardware'),
    (6, 'Wearables', 'Smartwatches, fitness bands, and trackers')");
    echo "Seeded default categories." . PHP_EOL;
}

// 8. Safely Migrate Plaintext Passwords to password_hash
$users = $conn->query("SELECT cid, username, cpass FROM cuser");
$migratedCount = 0;
while ($u = $users->fetch_assoc()) {
    $info = password_get_info($u['cpass']);
    if (empty($info['algo']) || $info['algoName'] === 'unknown') {
        $hashed = password_hash($u['cpass'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE cuser SET cpass=? WHERE cid=?");
        $stmt->bind_param("si", $hashed, $u['cid']);
        $stmt->execute();
        $migratedCount++;
        echo "Migrated password for user: " . $u['username'] . " (CID: " . $u['cid'] . ")" . PHP_EOL;
    }
}

echo "Migration finished successfully. Total passwords migrated: $migratedCount." . PHP_EOL;
