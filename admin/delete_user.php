<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token()) {
        $id = intval($_POST['id'] ?? 0);
        $currentUserId = (int)$_SESSION['user_id'];

        if ($id > 0) {
            if ($id === $currentUserId) {
                // Cannot delete yourself
                header('Location: customer_records.php?error=self');
                exit;
            }

            // Check if user is an admin
            $stmt = $conn->prepare("SELECT role FROM cuser WHERE cid = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $targetUser = $stmt->get_result()->fetch_assoc();

            if ($targetUser && $targetUser['role'] === 'Admin') {
                // Ensure there is at least one other admin
                $adminCountRes = $conn->query("SELECT COUNT(*) AS c FROM cuser WHERE role = 'Admin'");
                $adminCount = (int)$adminCountRes->fetch_assoc()['c'];
                if ($adminCount <= 1) {
                    header('Location: customer_records.php?error=last_admin');
                    exit;
                }
            }

            $delStmt = $conn->prepare("DELETE FROM cuser WHERE cid = ?");
            $delStmt->bind_param("i", $id);
            $delStmt->execute();
        }
    }
}

header('Location: customer_records.php');
exit;
