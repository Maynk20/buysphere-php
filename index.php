<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/auth.php";

init_session();

// Fetch Categories
$categories = [];
$catRes = $conn->query("SELECT id, category_name FROM categories ORDER BY category_name ASC");
if ($catRes) {
    while ($c = $catRes->fetch_assoc()) {
        $categories[] = $c;
    }
}

// Category filter
$catFilter = intval($_GET['cat'] ?? 0);

if ($catFilter > 0) {
    $stmt = $conn->prepare("
        SELECT i.*, c.category_name 
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id 
        WHERE i.category_id = ? 
        ORDER BY i.iid DESC
    ");
    $stmt->bind_param("i", $catFilter);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $sqlFetch = "
        SELECT i.*, c.category_name 
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id 
        ORDER BY i.iid DESC
    ";
    $result = $conn->query($sqlFetch);
}

$srNo = 1;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BuySphere — Shop Premium Tech &amp; Essentials</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/styles.css">
  <style>
    .dual-btn-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }
    .category-pills {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      justify-content: center;
      margin: 18px 0 28px;
    }
    .category-pill {
      display: inline-block;
      padding: 6px 16px;
      border-radius: 999px;
      border: 1px solid var(--border);
      background: var(--bg-card);
      color: var(--text-2);
      text-decoration: none;
      font-size: 0.85rem;
      font-weight: 500;
      transition: all 0.2s ease;
    }
    .category-pill:hover,
    .category-pill.active {
      background: var(--indigo);
      color: #fff;
      border-color: var(--indigo);
    }
    .stock-badge-corner {
      position: absolute;
      top: 10px;
      right: 10px;
      font-size: 0.72rem;
      font-weight: 600;
      padding: 3px 8px;
      border-radius: 6px;
      z-index: 2;
    }
  </style>
</head>

<body>

  <?php include 'includes/header.php'; ?>

  <div class="container">
    <div class="catalog-header">
      <h1>Explore Our Collection</h1>
      <p>Curated tech essentials and quality accessories — fast shipping &amp; guaranteed authenticity.</p>

      <!-- Live Search Bar -->
      <div class="search-wrap">
        <i class="bi bi-search search-icon"></i>
        <input type="text" id="product-search" placeholder="Search products by title..." autocomplete="off">
        <button class="search-clear" id="search-clear" title="Clear search"><i class="bi bi-x"></i></button>
      </div>
      <div class="search-stats" id="search-stats"></div>

      <!-- Category Filter Pills -->
      <div class="category-pills">
        <a href="index.php" class="category-pill <?= ($catFilter === 0) ? 'active' : '' ?>">All Products</a>
        <?php foreach ($categories as $cat): ?>
          <a href="index.php?cat=<?= $cat['id'] ?>" class="category-pill <?= ($catFilter === (int)$cat['id']) ? 'active' : '' ?>">
            <?= htmlspecialchars($cat['category_name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php $count = $result ? $result->num_rows : 0;
    if ($count === 0): ?>
      <div class="empty-state">
        <i class="bi bi-bag-x"></i>
        <p>No products found in this category. <a href="index.php">View all products →</a></p>
      </div>
    <?php else: ?>
      <div class="item-grid" id="product-grid">
        <?php while ($row = $result->fetch_assoc()): ?>
          <?php
          $dbImg = $row['img'] ?? '';
          if (filter_var($dbImg, FILTER_VALIDATE_URL)) {
              $src = htmlspecialchars($dbImg);
          } else {
              $img = !empty($dbImg) ? 'uploads/' . htmlspecialchars($dbImg) : '';
              $src = ($img && file_exists(__DIR__ . '/' . $img))
                  ? $img
                  : 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=500&q=80';
          }
          $stock = intval($row['stock'] ?? 0);
          ?>
          <div class="cards" data-name="<?= strtolower(htmlspecialchars($row['iname'])) ?>" style="position:relative;">
            <span class="item-badge">#<?= $srNo++ ?></span>

            <?php if ($stock <= 0): ?>
              <span class="stock-badge-corner chip-red">Out of Stock</span>
            <?php elseif ($stock < 10): ?>
              <span class="stock-badge-corner chip-amber">Low Stock (<?= $stock ?>)</span>
            <?php endif; ?>

            <div class="item-photo">
              <img src="<?= $src ?>" alt="<?= htmlspecialchars($row['iname']) ?>" loading="lazy">
            </div>
            <div class="item-body">
              <div style="margin-bottom:4px;">
                <span class="chip chip-indigo" style="font-size:0.7rem;padding:2px 8px;"><?= htmlspecialchars($row['category_name'] ?? 'General') ?></span>
              </div>
              <h3 class="item-title"><?= htmlspecialchars($row['iname']) ?></h3>
              <div class="item-price">₹ <?= number_format((float)$row['iprice'], 2) ?></div>
              <p class="item-msg"><?= htmlspecialchars($row['imsg']) ?></p>
            </div>
            <div class="item-footer">
              <div class="dual-btn-row">
                <a href="items/buy.php?id=<?= $row['iid'] ?>" class="btn btn-secondary">
                  <i class="bi bi-eye"></i> View
                </a>

                <?php if ($stock > 0): ?>
                  <form action="items/cart.php" method="post" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="id" value="<?= $row['iid'] ?>">
                    <input type="hidden" name="qty" value="1">
                    <button type="submit" class="btn btn-primary btn-full" title="Add to Bag">
                      <i class="bi bi-cart-plus"></i> Cart
                    </button>
                  </form>
                <?php else: ?>
                  <button type="button" class="btn btn-secondary btn-full" disabled style="opacity:0.5;cursor:not-allowed;">
                    Sold Out
                  </button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      </div>

      <!-- Live Search: No Results State -->
      <div class="no-results" id="no-results" style="display:none;">
        <i class="bi bi-search"></i>
        <p>No products match "<strong id="no-results-query"></strong>"</p>
      </div>
    <?php endif; ?>
  </div>

  <?php include 'includes/footer.php'; ?>
</body>

</html>
