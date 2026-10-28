<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

if (pcr_admin_logged_in()) {
    pcr_redirect(pcr_admin_url('index.php'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((string) ($_POST['username'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    try {
        if ($user === '' || $pass === '' || !pcr_attempt_login($user, $pass)) {
            $error = 'Utilizator sau parolă incorrectă.';
        } else {
            pcr_redirect(pcr_admin_url('index.php'));
        }
    } catch (Throwable $e) {
        $error = 'Nu mă pot conecta la baza de date. Rulează /admin/install mai întâi.';
    }
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login · Admin</title>
  <link rel="stylesheet" href="<?= pcr_h(pcr_admin_url('assets/admin.css')) ?>" />
</head>
<body class="admin">
  <div class="login-page">
    <form class="login-box" method="post" action="">
      <h1>Admin</h1>
      <p>Poiana Coziei Retreat</p>
      <?php if ($error !== ''): ?>
        <p class="flash flash--err"><?= pcr_h($error) ?></p>
      <?php endif; ?>
      <div class="form-grid" style="grid-template-columns:1fr">
        <label>Utilizator
          <input name="username" autocomplete="username" required />
        </label>
        <label>Parolă
          <input type="password" name="password" autocomplete="current-password" required />
        </label>
      </div>
      <div class="actions">
        <button class="btn" type="submit">Intră în cont</button>
      </div>
    </form>
  </div>
</body>
</html>
