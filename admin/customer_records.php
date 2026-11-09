<?php
require_once dirname(__DIR__) . "/config/db.php";
require_once dirname(__DIR__) . "/includes/auth.php";

require_admin();

$person = current_user()['name'] ?? 'Admin';
$currentUserId = (int)$_SESSION['user_id'];

$errorMsg = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'self') {
        $errorMsg = 'Security protection: You cannot delete your own active administrator account.';
    } elseif ($_GET['error'] === 'last_admin') {
        $errorMsg = 'Action denied: Cannot delete the only remaining administrator account.';
    }
}

$res = $conn->query("
    SELECT u.*, COUNT(o.id) AS total_orders 
    FROM cuser u 
    LEFT JOIN orders o ON u.cid = o.user_id 
    GROUP BY u.cid 
    ORDER BY u.cid ASC
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <link rel="icon" type="image/png" href="../assets/favicon.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Customer Directory — BuySphere Admin</title>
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
        <h1>User &amp; Customer Accounts</h1>
        <p>Hello, <strong><?= htmlspecialchars($person) ?></strong> — manage registered store accounts and access permissions.</p>
      </div>
      <div style="display:flex;gap:8px;">
        <a href="index.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> Dashboard</a>
        <a href="regadmin.php" class="btn btn-primary btn-sm">
          <i class="bi bi-shield-plus"></i> Add Admin
        </a>
      </div>
    </div>

    <?php if ($errorMsg): ?>
      <div class="alert alert-danger" style="margin-bottom:20px;">
        <i class="bi bi-shield-exclamation"></i>
        <div><?= htmlspecialchars($errorMsg) ?></div>
      </div>
    <?php endif; ?>

    <div class="table-wrap">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Full Name</th>
              <th>Username</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Orders</th>
              <th>Role</th>
              <th>Registered</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$res || $res->num_rows === 0): ?>
              <tr>
                <td colspan="9" class="text-center" style="padding:48px;color:var(--text-3);">
                  <i class="bi bi-people" style="font-size:2rem;display:block;margin-bottom:8px;"></i>
                  No registered users found.
                </td>
              </tr>
            <?php else: ?>
              <?php while ($row = $res->fetch_assoc()): ?>
                <?php
                $isSelf = ((int)$row['cid'] === $currentUserId);
                $roleBadge = ($row['role'] === 'Admin') ? 'chip-amber' : 'chip-indigo';
                ?>
                <tr>
                  <td><span class="chip chip-indigo">#<?= htmlspecialchars($row['cid']) ?></span></td>
                  <td>
                    <strong><?= htmlspecialchars($row['cname']) ?></strong>
                    <?php if ($isSelf): ?>
                      <span class="chip chip-green" style="font-size:0.7rem;padding:2px 6px;margin-left:4px;">You</span>
                    <?php endif; ?>
                  </td>
                  <td><code><?= htmlspecialchars($row['username']) ?></code></td>
                  <td><?= htmlspecialchars($row['cemail']) ?></td>
                  <td><?= htmlspecialchars($row['cnum'] ?: '—') ?></td>
                  <td><?= (int)$row['total_orders'] ?></td>
                  <td><span class="chip <?= $roleBadge ?>"><?= htmlspecialchars($row['role']) ?></span></td>
                  <td><span style="font-size:0.8rem;color:var(--text-3);"><?= date('d M Y', strtotime($row['created_at'])) ?></span></td>
                  <td style="text-align:right;">
                    <?php if ($isSelf): ?>
                      <span style="font-size:0.8rem;color:var(--text-3);font-style:italic;">Active Account</span>
                    <?php else: ?>
                      <form action="delete_user.php" method="post" style="display:inline;margin:0;padding:0;background:none;box-shadow:none;" onsubmit="return confirm('Permanently delete user <?= htmlspecialchars(addslashes($row['username'])) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $row['cid'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="Delete account">
                          <i class="bi bi-trash"></i> Delete
                        </button>
                      </form>
                    <?php endif; ?>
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
