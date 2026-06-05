<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['adminusername']) && empty($_COOKIE['adminusername'])) {
  header("Location: loginadmin.php");
  exit;
}

require_once dirname(__DIR__) . "/config/db.php";
$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
  $stmt = $conn->prepare("DELETE FROM cuser WHERE cid=?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
}
header('Location: customer_records.php');
exit;
?>
