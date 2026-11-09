<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token()) {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            // Find existing image to delete if local file
            $stmt = $conn->prepare("SELECT img FROM items WHERE iid = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $item = $stmt->get_result()->fetch_assoc();

            if ($item && !empty($item['img']) && !filter_var($item['img'], FILTER_VALIDATE_URL)) {
                $filePath = dirname(__DIR__) . '/uploads/' . $item['img'];
                // Only delete if it's not a seed placeholder image
                if (file_exists($filePath) && !str_starts_with($item['img'], 'seed_')) {
                    @unlink($filePath);
                }
            }

            $delStmt = $conn->prepare("DELETE FROM items WHERE iid = ?");
            $delStmt->bind_param('i', $id);
            $delStmt->execute();
        }
    }
}

header('Location: irecord.php');
exit;
