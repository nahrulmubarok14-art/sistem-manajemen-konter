<?php
session_start();
require_once '../config/app.php';
if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="login-wrapper">
    <div class="login-box">
      <div class="brand">
        <span class="brand-icon"><?= ikon('phone', 20) ?></span>
        <span class="brand-text"><strong><?= e(APP_NAME) ?></strong><small><?= e(APP_SUBTITLE) ?></small></span>
      </div>
      <h2>Masuk Petugas</h2>
      <p class="sub">Silakan masuk untuk mengelola konter.</p>

      <?php if (isset($_GET['error'])): ?>
        <?php if ($_GET['error'] === 'inactive'): ?>
          <p class="error">Akun Anda tidak aktif. Hubungi petugas lain yang memiliki akses.</p>
        <?php else: ?>
          <p class="error">Username atau password salah.</p>
        <?php endif; ?>
      <?php endif; ?>

      <form action="proses_login.php" method="POST">
        <label>Username</label>
        <input type="text" name="username" required autofocus autocomplete="username">

        <label>Password</label>
        <input type="password" name="password" required autocomplete="current-password">

        <button type="submit">Masuk</button>
      </form>
    </div>
  </div>
  <script src="../assets/js/ui.js" defer></script>
</body>
</html>
