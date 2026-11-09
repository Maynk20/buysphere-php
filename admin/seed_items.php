<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_admin();

$msg = '';
$mtype = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $msg = 'Invalid security session token. Please try again.';
        $mtype = 'danger';
    } else {
        $adjectives = ['Premium', 'Wireless', 'Smart', 'Ergonomic', 'Portable', 'Compact', 'Durable', 'Luxury', 'Advanced', 'Classic', 'Modern', 'Sleek', 'Ultra', 'Pro', 'Elite'];
        $nouns = ['Headphones', 'Speaker', 'Watch', 'Keyboard', 'Mouse', 'Monitor', 'Laptop Stand', 'Charger', 'Power Bank', 'Camera', 'Tablet', 'Microphone', 'Earbuds', 'Router', 'Tracker'];

        $imageMap = [
            'Headphones'   => 'seed_headphones.png',
            'Speaker'      => 'seed_speaker.png',
            'Watch'        => 'seed_watch.png',
            'Keyboard'     => 'seed_keyboard.png',
            'Mouse'        => 'seed_mouse.png',
            'Monitor'      => 'seed_monitor.png',
            'Laptop Stand' => 'seed_laptop_stand.png',
            'Charger'      => 'seed_charger.png',
            'Power Bank'   => 'seed_powerbank.png',
            'Camera'       => 'seed_camera.png',
            'Tablet'       => 'seed_tablet.png',
            'Microphone'   => 'seed_microphone.png',
            'Earbuds'      => 'seed_earbuds.png',
            'Router'       => 'seed_router.png',
            'Tracker'      => 'seed_tracker.png'
        ];

        $categoryMap = [
            'Headphones'   => 1, // Audio
            'Earbuds'      => 1,
            'Speaker'      => 1,
            'Microphone'   => 1,
            'Keyboard'     => 2, // Peripherals
            'Mouse'        => 2,
            'Laptop Stand' => 2,
            'Camera'       => 3, // Electronics
            'Tablet'       => 3,
            'Monitor'      => 3,
            'Charger'      => 4, // Power & Accessories
            'Power Bank'   => 4,
            'Router'       => 5, // Networking
            'Watch'        => 6, // Wearables
            'Tracker'      => 6
        ];

        $count = 0;
        $stmt = $conn->prepare("INSERT INTO items (iname, iprice, imsg, img, icode, stock, category_id) VALUES (?, ?, ?, ?, ?, ?, ?)");

        for ($i = 0; $i < 20; $i++) {
            $adj = $adjectives[array_rand($adjectives)];
            $noun = $nouns[array_rand($nouns)];
            $iname = $adj . ' ' . $noun . ' ' . rand(100, 9999);
            $iprice = rand(499, 19999) + 0.99;
            $imsg = "Experience outstanding performance with our $iname. Built with premium materials, modern design, and backed by a 1-year warranty.";
            $icode = rand(10000, 99999);
            $imgName = $imageMap[$noun];
            $catId = $categoryMap[$noun] ?? 3;
            $stock = rand(15, 60);

            $stmt->bind_param('sdssiii', $iname, $iprice, $imsg, $imgName, $icode, $stock, $catId);
            if ($stmt->execute()) {
                $count++;
            }
        }
        $msg = "Successfully added $count sample products to store inventory!";
        $mtype = 'success';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Seed Catalog — BuySphere Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include dirname(__DIR__) . '/includes/header.php'; ?>

  <div class="page-center">
    <div class="form-wrap" style="max-width:440px;text-align:center;">
      <div class="form-icon" style="background:var(--green-light);color:var(--green);"><i class="bi bi-database-add"></i></div>
      <h2>Catalog Generator</h2>
      <p>Instantly generate 20 sample products with categories, prices, images, and inventory stock.</p>

      <?php if ($msg): ?>
        <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;text-align:left;">
          <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
          <div><?= $msg ?></div>
        </div>
      <?php endif; ?>

      <form action="seed_items.php" method="post" style="box-shadow:none;padding:0;margin-top:20px;">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary btn-full btn-lg">
          <i class="bi bi-magic"></i> Generate 20 Products
        </button>
      </form>

      <div style="margin-top:20px;">
        <a href="irecord.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> View Inventory</a>
      </div>
    </div>
  </div>

  <?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>

</html>
