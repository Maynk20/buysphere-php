<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['adminusername']) && empty($_COOKIE['adminusername'])) {
     header("Location: loginadmin.php");
     exit;
}

require_once dirname(__DIR__) . "/config/db.php";

$msg = '';
$mtype = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     $adjectives = ['Premium', 'Wireless', 'Smart', 'Ergonomic', 'Portable', 'Compact', 'Durable', 'Luxury', 'Advanced', 'Classic', 'Modern', 'Sleek', 'Ultra', 'Pro', 'Elite'];
     $nouns = ['Headphones', 'Speaker', 'Watch', 'Keyboard', 'Mouse', 'Monitor', 'Laptop Stand', 'Charger', 'Power Bank', 'Camera', 'Tablet', 'Microphone', 'Earbuds', 'Router', 'Tracker'];

     // Product ke naam ke hisaab se sahi local image — title se match hogi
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

     $count = 0;
     for ($i = 0; $i < 50; $i++) {
          $adj = $adjectives[array_rand($adjectives)];
          $noun = $nouns[array_rand($nouns)];
          $iname = $adj . ' ' . $noun . ' ' . rand(100, 9999);
          $iprice = rand(499, 19999) + 0.99;
          $imsg = "Experience the best quality with our $iname. It features top-notch build quality and excellent performance. Perfect for everyday use and an ideal addition to your tech collection.";
          $icode = rand(1000, 10000);

          $imgName = $imageMap[$noun];
          $stmt = $conn->prepare("INSERT INTO items (iname, iprice, imsg, img, icode) VALUES (?, ?, ?, ?, ?)");
          $stmt->bind_param('sdssi', $iname, $iprice, $imsg, $imgName, $icode);
          if ($stmt->execute()) {
               $count++;
          }
     }
     $msg = "Successfully generated and added $count random items to the inventory!";
     $mtype = 'success';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
     <link rel="icon" type="image/png" href="../assets/favicon.png">
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Seed Items — BuySphere</title>
     <link rel="preconnect" href="https://fonts.googleapis.com">
     <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
     <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
     <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
     <?php include '../includes/header.php'; ?>

     <div class="page-center">
          <div class="form-wrap" style="max-width:400px;text-align:center;">
               <div class="form-icon" style="background:var(--green-light);color:var(--green);"><i class="bi bi-database-add"></i></div>
               <h2>Seed 50 Items</h2>
               <p>Click below to automatically generate 50 unique random products with matching images for your store.</p>
               <?php if ($msg): ?>
                    <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;text-align:left;">
                         <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                         <div><?= $msg ?></div>
                    </div>
               <?php endif; ?>
               <form action="seed_items.php" method="post" style="box-shadow:none;padding:0;margin-top:20px;">
                    <button type="submit" class="btn btn-primary btn-full btn-lg"><i class="bi bi-magic"></i> Generate 50 Items</button>
               </form>
               <div style="margin-top:20px;">
                    <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
               </div>
          </div>
     </div>
</body>

</html>