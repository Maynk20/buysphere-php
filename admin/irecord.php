<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_admin();

$person = current_user()['name'] ?? 'Admin';

$sql = "
    SELECT i.*, c.category_name 
    FROM items i 
    LEFT JOIN categories c ON i.category_id = c.id 
    ORDER BY i.iid DESC
";
$res = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventory — BuySphere Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include dirname(__DIR__) . '/includes/header.php'; ?>

  <div class="container">
    <div class="page-header">
      <div>
        <h1>Product Inventory</h1>
        <p>Hello, <strong><?= htmlspecialchars($person) ?></strong> — manage store catalog, pricing, and stock levels.</p>
      </div>
      <div style="display:flex;gap:8px;">
        <a href="index.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> Dashboard</a>
        <a href="itemreg.php" class="btn btn-primary btn-sm">
          <i class="bi bi-plus-lg"></i> Add Product
        </a>
      </div>
    </div>

    <div class="table-wrap">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Product</th>
              <th>Category</th>
              <th>Price</th>
              <th>Stock</th>
              <th>Description</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$res || $res->num_rows === 0): ?>
              <tr>
                <td colspan="7" class="text-center" style="padding:48px;color:var(--text-3);">
                  <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:8px;"></i>
                  No products found. <a href="itemreg.php">Add the first product →</a>
                </td>
              </tr>
            <?php else: ?>
              <?php while ($row = $res->fetch_assoc()): ?>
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
                $stock = intval($row['stock'] ?? 0);
                ?>
                <tr>
                  <td><span class="chip chip-indigo">#<?= htmlspecialchars($row['iid']) ?></span></td>
                  <td>
                    <div style="display:flex;align-items:center;gap:12px;">
                      <img src="<?= $src ?>" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                      <div>
                        <strong><?= htmlspecialchars($row['iname']) ?></strong>
                        <div style="font-size:0.75rem;color:var(--text-3);">Code: <?= htmlspecialchars($row['icode']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="chip chip-indigo" style="font-size:0.75rem;"><?= htmlspecialchars($row['category_name'] ?? 'General') ?></span>
                  </td>
                  <td style="font-weight:700;color:var(--indigo);">₹ <?= number_format((float)$row['iprice'], 2) ?></td>
                  <td>
                    <?php if ($stock <= 0): ?>
                      <span class="chip chip-red" style="font-size:0.75rem;">Out of Stock</span>
                    <?php elseif ($stock < 10): ?>
                      <span class="chip chip-amber" style="font-size:0.75rem;">Low: <?= $stock ?></span>
                    <?php else: ?>
                      <span class="chip chip-green" style="font-size:0.75rem;"><?= $stock ?></span>
                    <?php endif; ?>
                  </td>
                  <td style="max-width:200px;">
                    <span style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;color:var(--text-2);font-size:.8125rem;">
                      <?= htmlspecialchars($row['imsg']) ?>
                    </span>
                  </td>
                  <td style="text-align:right;">
                    <div style="display:inline-flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
                      <a href="../items/buy.php?id=<?= $row['iid'] ?>" class="btn btn-secondary btn-sm" title="View in store">
                        <i class="bi bi-eye"></i>
                      </a>
                      <a href="update.php?id=<?= $row['iid'] ?>" class="btn btn-secondary btn-sm" style="color:var(--indigo);" title="Edit product">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <form action="delete.php" method="post" style="display:inline;margin:0;padding:0;background:none;box-shadow:none;" onsubmit="return confirm('Permanently delete this product?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $row['iid'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="Delete product">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>

</html>
