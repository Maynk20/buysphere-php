<?php
/**
 * BuySphere Database Connection Configuration
 * Compatible with Localhost (XAMPP) and ProFreeHost / cPanel Hosting.
 */

// -------------------------------------------------------------
// 1. CONFIGURATION CREDENTIALS
// -------------------------------------------------------------

// Localhost XAMPP Default:
$db_server = "localhost";
$db_user   = "root";
$db_pass   = "";
$db_name   = "shopping";

// For ProFreeHost Hosting:
// 1. Go to ProFreeHost Client Area -> Manage -> Control Panel.
// 2. Click "MySQL Databases" to see your Host, Username, and DB Name.
// 3. Uncomment and update the 4 lines below with your hosting details:
/*
$db_server = "sqlXXX.profreehost.com"; // MySQL Hostname from cPanel
$db_user   = "unaux_XXXXXX";           // MySQL Username from cPanel
$db_pass   = "YOUR_ACCOUNT_PASSWORD"; // Account Password
$db_name   = "unaux_XXXXXX_shopping";  // Full Database Name
*/

// Environment variables fallback (if set on cloud/hosting)
if (getenv('DB_HOST')) $db_server = getenv('DB_HOST');
if (getenv('DB_USER')) $db_user   = getenv('DB_USER');
if (getenv('DB_PASS') !== false && getenv('DB_PASS') !== null) $db_pass = getenv('DB_PASS');
if (getenv('DB_NAME')) $db_name   = getenv('DB_NAME');

// -------------------------------------------------------------
// 2. ESTABLISH CONNECTION
// -------------------------------------------------------------
$conn = mysqli_connect($db_server, $db_user, $db_pass, $db_name);

// Check connection
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    die("Database connection failed. Please check config/db.php settings. (MySQL Error: " . mysqli_connect_error() . ")");
}

// Enforce modern UTF-8 encoding
mysqli_set_charset($conn, "utf8mb4");
?>
