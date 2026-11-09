<?php
// Configures
$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shopping";

// Make a Connection
$conn = mysqli_connect(
	$db_server,
	$db_user,
	$db_pass,
	$db_name
);

// Check The Connection
if (!$conn) {
	error_log("Database connection failed: " . mysqli_connect_error());
	die("Database connection failed. Please try again later.");
}

mysqli_set_charset($conn, "utf8mb4");

?>