<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

init_session();

$msg = '';
$mtype = '';

$user = current_user();
$name = $user['name'] ?? '';
$email = $user['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $msg = 'Security token invalid. Please try again.';
        $mtype = 'danger';
    } else {
        $name    = trim($_POST['name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $message = trim($_POST['complaint'] ?? '');

        if (empty($name) || empty($email) || empty($message)) {
            $msg = 'Please fill out all fields before submitting.';
            $mtype = 'danger';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Please provide a valid email address.';
            $mtype = 'danger';
        } else {
            $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $message);
            if ($stmt->execute()) {
                $msg = 'Thank you! Your message has been received. Our support team will review it promptly.';
                $mtype = 'success';
                $message = '';
            } else {
                $msg = 'Unable to send your message right now. Please try again later.';
                $mtype = 'danger';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Help & Support — BuySphere</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/styles.css">
</head>

<body>
  <?php include '../includes/header.php'; ?>

  <div class="container">
    <div class="page-center" style="min-height: calc(100vh - 180px);">
      <div class="form-wrap" style="max-width: 580px;">
        <div class="form-icon" style="background:var(--indigo-light); color:var(--indigo);"><i class="bi bi-question-circle"></i></div>
        <h2>Customer Support & Feedback</h2>
        <p>Have an inquiry, issue, or feedback regarding an order? Send us a message.</p>

        <?php if ($msg): ?>
          <div class="alert alert-<?= $mtype ?>" style="margin-top:20px;">
            <i class="bi bi-<?= $mtype === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <div><?= $msg ?></div>
          </div>
        <?php endif; ?>

        <form action="contact.php" method="POST" style="margin-top:24px;">
          <?= csrf_field() ?>
          <div class="form-group">
            <label for="name"><i class="bi bi-person"></i> Full Name *</label>
            <input type="text" name="name" id="name" placeholder="Enter Full Name" value="<?= htmlspecialchars($name) ?>" required>
          </div>
          <div class="form-group">
            <label for="email"><i class="bi bi-envelope"></i> Email Address *</label>
            <input type="email" name="email" id="email" placeholder="you@example.com" value="<?= htmlspecialchars($email) ?>" required>
          </div>
          <div class="form-group">
            <label for="complaint"><i class="bi bi-chat-left-text"></i> Message or Issue Details *</label>
            <textarea name="complaint" id="complaint" placeholder="Describe your question or issue in detail..." required style="min-height:110px;"><?= htmlspecialchars($message ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px;">
            <i class="bi bi-send"></i> Submit Message
          </button>
        </form>
      </div>
    </div>
  </div>

  <?php include '../includes/footer.php'; ?>
</body>

</html>
