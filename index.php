<?php require_once __DIR__ . "/config/db.php"; ?>
<?php
$sqlFetch = "SELECT * FROM items";
$result   = mysqli_execute_query($conn, $sqlFetch);
$srNo     = 1;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BuySphere — Shop the Best</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/styles.css">
  <style>
    /* page-specific overrides only */
    .dual-btn-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }
  </style>

</head>

<body>

  <?php include 'includes/header.php'; ?>

  <div class="container">
    <div class="catalog-header">
      <h1>Explore Our Collection</h1>
      <p>Curated quality — find what you need, fast.</p>

      <!-- Search Bar -->
      <div class="search-wrap">
        <i class="bi bi-search search-icon"></i>
        <input type="text" id="product-search" placeholder="Search products…" autocomplete="off">
        <button class="search-clear" id="search-clear" title="Clear search"><i class="bi bi-x"></i></button>
      </div>
      <div class="search-stats" id="search-stats"></div>
    </div>

    <?php $count = mysqli_num_rows($result);
    if ($count === 0): ?>
      <div class="empty-state">
        <i class="bi bi-bag-x"></i>
        <p>No products yet. <a href="admin/itemreg.php">Add the first item →</a></p>
      </div>
    <?php else: ?>
      <div class="item-grid" id="product-grid">
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
          <div class="cards" data-name="<?= strtolower(htmlspecialchars($row['iname'])) ?>">
            <span class="item-badge">#<?= $srNo++ ?></span>
            <div class="item-photo">
              <?php
              $dbImg = $row['img'] ?? '';
              if (filter_var($dbImg, FILTER_VALIDATE_URL)) {
                $src = htmlspecialchars($dbImg);
              } else {
                $img = !empty($dbImg) ? 'uploads/' . htmlspecialchars($dbImg) : '';
                $src = ($img && file_exists(__DIR__ . '/' . $img))
                  ? $img
                  : 'https://images.unsplash.com/photo-15753356898b6baf30?auto=format&fit=crop&w=500&q=80';
              }
              ?>
              <img src="<?= $src ?>" alt="<?= htmlspecialchars($row['iname']) ?>">
            </div>
            <div class="item-body">
              <h3 class="item-title"><?= htmlspecialchars($row['iname']) ?></h3>
              <div class="item-price"><?= number_format((float)$row['iprice'], 2) ?></div>
              <p class="item-msg"><?= htmlspecialchars($row['imsg']) ?></p>
            </div>
            <div class="item-footer">
              <div class="dual-btn-row">
                <a href="items/buy.php?id=<?= $row['iid'] ?>" class="btn btn-secondary">
                  <i class="bi bi-eye"></i> View
                </a>
                <form action="items/cart.php" method="post" style="margin:0;">
                  <input type="hidden" name="action" value="add">
                  <input type="hidden" name="id" value="<?= $row['iid'] ?>">
                  <input type="hidden" name="qty" value="1">
                  <button type="submit" class="btn btn-primary btn-full" title="Add to Cart">
                    <i class="bi bi-cart-plus"></i> Cart
                  </button>
                </form>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      </div>

      <!-- No Results State (hidden by default) -->
      <div class="no-results" id="no-results" style="display:none;">
        <i class="bi bi-search"></i>
        <p>No products match "<strong id="no-results-query"></strong>"</p>
      </div>
    <?php endif; ?>
  </div>

  <?php include 'includes/footer.php'; ?>
</body>

</html>