-- ========================================================
-- BuySphere E-Commerce Complete Database Setup
-- Compatible with: MySQL 5.7+, MySQL 8.0+, MariaDB 10.3+
-- Optimized for: ProFreeHost, InfinityFree, cPanel, XAMPP
-- ========================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- 1. DROP EXISTING TABLES (Reverse dependency order)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `items`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `cuser`;
DROP TABLE IF EXISTS `categories`;

-- --------------------------------------------------------
-- 2. TABLE: categories
-- --------------------------------------------------------
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_cat_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial Categories
INSERT INTO `categories` (`id`, `category_name`, `description`, `created_at`) VALUES
(1, 'Audio', 'Headphones, earbuds, speakers, and audio equipment', '2026-11-08 08:09:23'),
(2, 'Peripherals', 'Keyboards, mice, and computer accessories', '2026-11-08 08:09:23'),
(3, 'Electronics', 'Displays, cameras, tablets, and smart gadgets', '2026-11-08 08:09:23'),
(4, 'Power & Accessories', 'High-speed chargers, cables, and power banks', '2026-11-08 08:09:23'),
(5, 'Networking', 'High-speed routers and networking hardware', '2026-11-08 08:09:23'),
(6, 'Wearables', 'Smartwatches, fitness bands, and trackers', '2026-11-08 08:09:23');

-- --------------------------------------------------------
-- 3. TABLE: cuser (Customers & Administrators)
-- --------------------------------------------------------
CREATE TABLE `cuser` (
  `cid` int(11) NOT NULL AUTO_INCREMENT,
  `cname` varchar(100) NOT NULL,
  `cpass` varchar(255) NOT NULL,
  `cemail` varchar(100) NOT NULL,
  `cnum` varchar(20) NOT NULL DEFAULT '',
  `cage` int(5) NOT NULL DEFAULT 0,
  `caddress` text NOT NULL DEFAULT '',
  `username` varchar(100) NOT NULL,
  `role` enum('Admin','Customer') NOT NULL DEFAULT 'Customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`cid`),
  KEY `idx_cuser_user` (`username`),
  KEY `idx_cuser_email` (`cemail`),
  KEY `idx_cuser_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Users:
-- Admin Login    : username: admin      | password: AdminPass@123
-- Customer Login : username: mayank1801 | password: 12345
INSERT INTO `cuser` (`cid`, `cname`, `cpass`, `cemail`, `cnum`, `cage`, `caddress`, `username`, `role`, `created_at`, `updated_at`) VALUES
(1, 'Mayank Thakkar', '$2y$10$q6rCfnR.LHgxoHu8hMuKtuP9wrcfKY2LF95koSysbGxk1PKyrx9z2', 'mayank.thakkar@example.com', '9876543210', 25, '101, Star Residency, Ahmedabad', 'mayank', 'Customer', '2026-11-08 08:09:09', '2026-11-08 08:10:14'),
(2, 'Administrator', '$2y$10$CxsVWIifSxe3BB7ht3iQBexmQjjm6i./.MnaDJycNiXnUApQHniTa', 'admin@buysphere.com', '0', 0, 'Headquarters', 'admin', 'Admin', '2026-11-08 08:09:09', '2026-11-09 07:43:24'),
(3, 'Mayank', '$2y$10$2UBUtIZoZmnI7vEPjRb.ZeIzzdnYWB1hw34i5gwA9fVj3gzdaU2Mq', 'thakkarmayank26@gmail.com', '9998920070', 18, 'Bhuj, Gujarat', 'mayank1801', 'Customer', '2026-11-08 08:09:09', '2026-11-08 08:10:14');

-- --------------------------------------------------------
-- 4. TABLE: items (Products Catalog)
-- --------------------------------------------------------
CREATE TABLE `items` (
  `iid` int(11) NOT NULL AUTO_INCREMENT,
  `iname` varchar(150) NOT NULL,
  `iprice` decimal(10,2) NOT NULL,
  `imsg` text NOT NULL,
  `img` varchar(300) NOT NULL DEFAULT '',
  `icode` int(11) NOT NULL DEFAULT 0,
  `stock` int(11) NOT NULL DEFAULT 50,
  `category_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`iid`),
  KEY `idx_items_cat` (`category_id`),
  KEY `idx_items_price` (`iprice`),
  CONSTRAINT `fk_items_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15 Standard Products (Matched with default catalog assets)
INSERT INTO `items` (`iid`, `iname`, `iprice`, `imsg`, `img`, `icode`, `stock`, `category_id`, `created_at`, `updated_at`) VALUES
(1, 'Ultra HD 4K Digital Vlog Camera', 14999.00, 'Capture life best moments in stunning 4K clarity. Features optical image stabilization, high-speed autofocus, and crisp low-light performance.', 'seed_camera.png', 97675, 50, 3, '2026-11-08 08:09:09', '2026-11-09 07:53:03'),
(2, '65W GaN Fast Wall Charger', 1499.00, 'Compact yet powerful fast charger with dual Type-C and USB-A ports. Compatible with laptops, tablets, and smartphones.', 'seed_charger.png', 71294, 50, 4, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(3, 'Pro Wireless Noise-Cancelling Earbuds', 2999.00, 'True wireless earbuds featuring 32-hour total battery life, active noise cancellation, and IPX5 water resistance for workouts.', 'seed_earbuds.png', 50269, 50, 1, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(4, 'Studio Hi-Fi Over-Ear Wireless Headphones', 4499.00, 'Premium acoustic sound with deep bass, ultra-soft memory foam earcups, and up to 40 hours of playtime on a single charge.', 'seed_headphones.png', 71585, 50, 1, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(5, 'RGB Mechanical Gaming Keyboard', 3499.00, 'Tactile mechanical switches with customizable per-key RGB backlighting and durable aircraft-grade aluminum frame.', 'seed_keyboard.png', 91239, 50, 2, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(6, 'Ergonomic Aluminum Laptop Stand', 1299.00, 'Adjustable height ergonomic riser crafted from anodized aluminum. Promotes healthy posture and superior cooling airflow.', 'seed_laptop_stand.png', 64264, 50, 2, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(7, 'Studio Condenser USB Streaming Microphone', 3999.00, 'Broadcast-grade cardioid polar pattern condenser mic with built-in pop filter and zero-latency headphone monitoring.', 'seed_microphone.png', 90144, 50, 1, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(8, '27-inch 165Hz IPS QHD Gaming Monitor', 18499.00, 'Razor-sharp 2K QHD resolution with blazing 165Hz refresh rate, 1ms response time, and HDR10 support for creative work and gaming.', 'seed_monitor.png', 44872, 50, 3, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(9, 'Precision Wireless Ergonomic Mouse', 1199.00, 'Ergonomic contour design with high-precision optical tracking, silent clicks, and dual Bluetooth/2.4GHz connectivity.', 'seed_mouse.png', 78681, 50, 2, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(10, '20000mAh 22.5W Fast Power Bank', 1899.00, 'High-capacity power bank supporting fast charging protocols with dual USB-C ports. Multi-layer circuit protection ensures safety.', 'seed_powerbank.png', 83936, 50, 4, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(11, 'Dual-Band Wi-Fi 6 Gigabit Router', 3299.00, 'Next-gen Wi-Fi 6 speeds up to 1.8 Gbps with four high-gain antennas for whole-home uninterrupted coverage.', 'seed_router.png', 83284, 50, 5, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(12, 'Portable Waterproof Bluetooth Speaker', 2499.00, '360-degree room-filling stereo sound with punchy bass, IPX7 waterproof rating, and 14-hour continuous battery.', 'seed_speaker.png', 93982, 50, 1, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(13, '10.4-inch 2K Display Octa-Core Tablet', 13999.00, 'Vivid 2K IPS touchscreen with quad stereo speakers, high-speed octa-core processor, and slim metallic unibody.', 'seed_tablet.png', 37943, 50, 3, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(14, 'Smart Bluetooth Key & Luggage Tracker', 899.00, 'Never lose your essentials again. Real-time proximity alerts, replaceable battery, and seamless smartphone sync.', 'seed_tracker.png', 71129, 50, 6, '2026-11-08 08:09:09', '2026-11-08 08:09:23'),
(15, 'Smart Fitness Watch with AMOLED Display', 3599.00, 'Always-on AMOLED display with heart rate monitoring, SpO2 sensor, 100+ workout modes, and 10-day battery life.', 'seed_watch.png', 87179, 50, 6, '2026-11-08 08:09:09', '2026-11-08 08:09:23');

-- --------------------------------------------------------
-- 5. TABLE: orders (Customer Orders)
-- --------------------------------------------------------
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_ref` varchar(32) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `order_for` varchar(50) NOT NULL,
  `delivery_address` text NOT NULL,
  `payment_mode` varchar(50) NOT NULL,
  `order_status` enum('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
  `payment_status` enum('Pending','Paid','Failed') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_orders_ref` (`order_ref`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`order_status`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `cuser` (`cid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. TABLE: order_items (Items linked to each Order)
-- --------------------------------------------------------
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `item_total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_oi_order` (`order_id`),
  KEY `idx_oi_product` (`product_id`),
  CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oi_product` FOREIGN KEY (`product_id`) REFERENCES `items` (`iid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. TABLE: contact_messages (Customer Support / Inquiries)
-- --------------------------------------------------------
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Re-enable Foreign Key Checks and Commit
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
