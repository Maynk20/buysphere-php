<?php
require_once dirname(__DIR__) . "/config/db.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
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
          <form action="contact.php" method="POST" class="form-wrap" style="margin: 40px auto; max-width: 600px;">
               <div class="form-group">
                    <label for="name">Name: </label>
                    <input type="text" name="name" id="name" placeholder="Enter Full Name">
               </div>
               <div class="form-group">
                    <label for="email">Email: </label>
                    <input type="email" name="email" id="email" placeholder="Enter Your Email">
               </div>
               <div class="form-group">
                    <label for="complaint">Complaint: </label>
                    <textarea name="complaint" id="complaint"></textarea>
               </div>
               <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:18px;">
                    <i class="bi bi-send"></i> Submit Complaint
               </button>
          </form>
     </div>
     <?php include '../includes/footer.php'; ?>
</body>

</html>