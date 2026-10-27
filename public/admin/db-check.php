<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$cfg = pcr_load_db_config();
$tokenExpected = (string) ($cfg['install_token'] ?? '');
$tokenGiven = (string) ($_GET['token'] ?? '');

if ($tokenExpected === '' || !hash_equals($tokenExpected, $tokenGiven)) {
    http_response_code(403);
    echo 'Forbidden. Use ?token=INSTALL_TOKEN from configDB.';
    exit;
}

header('Content-Type: text/html; charset=UTF-8');

$host = (string) ($cfg['host'] ?? 'localhost');
$name = (string) ($cfg['name'] ?? '');
$user = (string) ($cfg['user'] ?? '');
$pass = (string) ($cfg['pass'] ?? '');
$charset = (string) ($cfg['charset'] ?? 'utf8mb4');
$socket = (string) ($cfg['socket'] ?? '');

$steps = [];

mysqli_report(MYSQLI_REPORT_OFF);

// 1) Connect to server only
$serverOk = false;
$dbOk = false;
$serverError = '';
$dbError = '';
$version = '';

try {
    if ($socket !== '') {
        $mysqli = @mysqli_connect($host, $user, $pass, '', null, $socket);
    } else {
        $mysqli = @mysqli_connect($host, $user, $pass);
    }
    if (!$mysqli) {
        $serverError = mysqli_connect_error() ?: 'unknown connect error';
    } else {
        $serverOk = true;
        $version = $mysqli->server_info ?: '';
        if ($name !== '') {
            if (@$mysqli->select_db($name)) {
                $dbOk = true;
                @$mysqli->set_charset($charset);
            } else {
                $dbError = $mysqli->error ?: 'cannot select database';
            }
        }
        $mysqli->close();
    }
} catch (Throwable $e) {
    $serverError = $e->getMessage();
}

function badge(bool $ok): string
{
    return $ok
        ? '<span style="color:#2f6b4a;font-weight:700">OK</span>'
        : '<span style="color:#8c3030;font-weight:700">FAIL</span>';
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>DB check</title>
  <link rel="stylesheet" href="<?= pcr_h(pcr_admin_url('assets/admin.css')) ?>" />
</head>
<body class="admin">
  <div class="login-page">
    <div class="login-box" style="width:min(560px,100%)">
      <h1>DB connection check</h1>
      <p>Rulează pe serverul Hostico (localhost). Nu afișează parola.</p>

      <div class="panel" style="margin:1rem 0;padding:1rem;border:1px solid #ddd;border-radius:12px">
        <p><strong>Host:</strong> <?= pcr_h($host) ?: '(empty)' ?></p>
        <p><strong>User:</strong> <?= pcr_h($user) ?: '(empty)' ?></p>
        <p><strong>Database:</strong> <?= pcr_h($name) ?: '(empty)' ?></p>
        <p><strong>Charset:</strong> <?= pcr_h($charset) ?></p>
        <p><strong>Socket:</strong> <?= pcr_h($socket !== '' ? $socket : '(default)') ?></p>
      </div>

      <p>1) Login MySQL server: <?= badge($serverOk) ?></p>
      <?php if ($serverOk): ?>
        <p class="muted">Server: <?= pcr_h($version) ?></p>
      <?php else: ?>
        <p class="flash flash--err"><?= pcr_h($serverError) ?></p>
        <p class="muted">Parolă greșită sau user inexistent. Verifică în cPanel → MySQL Databases → Current Users.</p>
      <?php endif; ?>

      <p>2) Access database <code><?= pcr_h($name) ?></code>: <?= badge($dbOk) ?></p>
      <?php if ($serverOk && !$dbOk): ?>
        <p class="flash flash--err"><?= pcr_h($dbError) ?></p>
        <p class="muted">
          În cPanel → <strong>MySQL Databases</strong> → <strong>Add User To Database</strong>:<br>
          user <code><?= pcr_h($user) ?></code> + DB <code><?= pcr_h($name) ?></code> →
          <strong>ALL PRIVILEGES</strong>.
        </p>
      <?php endif; ?>

      <?php if ($dbOk): ?>
        <p class="flash flash--ok">Conexiunea funcționează. Poți rula install.</p>
        <div class="actions">
          <a class="btn" href="<?= pcr_h(pcr_admin_url('install.php?token=' . rawurlencode($tokenGiven))) ?>">Deschide install</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
