<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['adminusername']) && empty($_COOKIE['adminusername'])) {
  header("Location: loginadmin.php");
  exit;
}
$person = $_SESSION['adminusername'] ?? ($_COOKIE['adminusername'] ?? 'Guest');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventory — BuySphere</title>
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
        <h1>Product Inventory</h1>
        <p>Hello, <strong><?= htmlspecialchars($person) ?></strong> — manage all store products below.</p>
      </div>
      <a href="itemreg.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg"></i> Add Product
      </a>
    </div>

    <div class="table-wrap">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Product</th>
              <th>Price</th>
              <th>Description</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            require_once dirname(__DIR__) . "/config/db.php";
            try {
              $res = mysqli_query($conn, "SELECT * FROM items");
              if (mysqli_num_rows($res) === 0): ?>
                <tr>
                  <td colspan="5" class="text-center" style="padding:48px;color:var(--text-3);">
                    <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:8px;"></i>
                    No products found. <a href="itemreg.php">Add one →</a>
                  </td>
                </tr>
                <?php else: while ($row = mysqli_fetch_assoc($res)): ?>
                  <tr>
                    <td><span class="chip chip-indigo">#<?= htmlspecialchars($row['iid']) ?></span></td>
                    <td>
                      <div style="display:flex;align-items:center;gap:12px;">
                        <?php
                        $imgName = $row['img'] ?? '';
                        if (filter_var($imgName, FILTER_VALIDATE_URL)) {
                          $src = htmlspecialchars($imgName);
                        } else {
                          $imgFile = dirname(__DIR__) . '/uploads/' . $imgName;
                          $src = (!empty($imgName) && file_exists($imgFile))
                            ? '../uploads/' . htmlspecialchars($imgName)
                            : 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=80&q=80';
                        }
                        ?>
                        <img src="<?= $src ?>" alt="<?= htmlspecialchars($row['iname']) ?>" style="width:36px;height:36px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                        <strong><?= htmlspecialchars($row['iname']) ?></strong>
                      </div>
                    </td>
                    <td style="font-weight:700;color:var(--indigo);">₹ <?= number_format((float)$row['iprice'], 2) ?></td>
                    <td style="max-width:220px;">
                      <span style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;color:var(--text-2);font-size:.8125rem;">
                        <?= htmlspecialchars($row['imsg']) ?>
                      </span>
                    </td>
                    <td>
                      <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <a href="../items/buy.php?id=<?= $row['iid'] ?>" class="btn btn-secondary btn-sm">
                          <i class="bi bi-bag"></i> Buy
                        </a>
                        <a href="update.php?id=<?= $row['iid'] ?>" class="btn btn-secondary btn-sm" style="color:var(--indigo);">
                          <i class="bi bi-pencil"></i> Edit
                        </a>
                        <a href="delete.php?id=<?= $row['iid'] ?>" class="btn btn-danger btn-sm"
                          onclick="return confirm('Delete this product permanently?');">
                          <i class="bi bi-trash"></i>
                        </a>
                      </div>
                    </td>
                  </tr>
              <?php endwhile;
              endif;
            } catch (mysqli_sql_exception $e) { ?>
              <tr>
                <td colspan="5" class="text-center" style="color:var(--red);padding:32px;">Database error.</td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>

  <?php include '../includes/footer.php'; ?>
</body>

</html>