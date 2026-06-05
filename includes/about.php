<?php
require_once dirname(__DIR__) . "/config/db.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>About Us — BuySphere</title>
     <link rel="preconnect" href="https://fonts.googleapis.com">
     <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
     <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
     <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
     <?php include '../includes/header.php'; ?>

     <div class="container">
     <div style="text-align: center; margin-bottom: 24px; color: var(--indigo); font-size: 2.5rem;">
          <i class="bi bi-person-workspace"></i>
     </div>

     <h2 style="margin-bottom: 16px; text-align: center;">About This Project</h2>

     <p style="margin-bottom: 24px; color: var(--text-2); line-height: 1.8; text-align: center;">
          Welcome to <strong>BuySphere</strong>, an e-commerce platform developed as an educational and practical learning project by <strong>Mayank Thakkar</strong>, a Bachelor of Computer Applications (BCA) student. This project was created to gain real-world experience in web development and understand how modern online shopping systems work.
     </p>

     <hr class="divider">

     <h3 style="margin-bottom: 12px; color: var(--indigo);">Project Purpose</h3>

     <p style="margin-bottom: 24px; color: var(--text-2); line-height: 1.8;">
          BuySphere has been carefully designed and developed using modern web technologies to simulate a real-world e-commerce platform. The project focuses on providing a smooth user experience while implementing essential features such as product management, user accounts, shopping carts, and secure data handling.
     </p>

     <h3 style="margin-bottom: 12px; color: var(--indigo);">Technologies Used</h3>

     <ul style="margin-bottom: 24px; color: var(--text-2); padding-left: 20px; line-height: 1.8;">
          <li>PHP for backend development</li>
          <li>MySQL for database management</li>
          <li>HTML5, CSS3, and JavaScript for frontend design</li>
          <li>Responsive and user-friendly interface</li>
     </ul>

     <h3 style="margin-bottom: 12px; color: var(--indigo);">About the Developer</h3>

     <p style="color: var(--text-2); line-height: 1.8;">
          Hi, I'm <strong>Mayank Thakkar</strong>, a BCA student passionate about software and web development. Through projects like BuySphere, I continuously improve my technical skills and gain practical industry experience by building real-world applications.
     </p>
</div>
     <?php include '../includes/footer.php'; ?>
</body>

</html>