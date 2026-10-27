<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$cfg = pcr_load_db_config();
$tokenExpected = (string) ($cfg['install_token'] ?? '');
$tokenGiven = (string) ($_GET['token'] ?? $_POST['token'] ?? '');

if ($tokenExpected === '' || !hash_equals($tokenExpected, $tokenGiven)) {
    http_response_code(403);
    echo 'Forbidden. Use ?token=INSTALL_TOKEN from configDB.';
    exit;
}

$schemaFile = dirname(__DIR__, 2) . '/scripts/schema.sql';
if (!is_file($schemaFile)) {
    // Dist deploy: schema shipped next to admin
    $schemaFile = __DIR__ . '/schema.sql';
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db = pcr_db();
        $sql = file_get_contents($schemaFile);
        if ($sql === false) {
            throw new RuntimeException('schema.sql missing');
        }
        $db->multi_query($sql);
        while ($db->more_results() && $db->next_result()) {
            // flush multi_query
        }

        $accs = [
            ['casa-din-piatra', 'Pensiunea Casa din Piatră', 'Casa din Piatră Guesthouse', 1],
            ['casuta-din-poiana', 'Căsuța din Poiană', 'Căsuța din Poiană', 2],
            ['casuta-de-hobbit', 'Căsuța de Hobbit', 'Căsuța de Hobbit', 3],
        ];
        $insAcc = $db->prepare(
            'INSERT INTO accommodations (slug, name_ro, name_en, sort_order)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE name_ro = VALUES(name_ro), name_en = VALUES(name_en), sort_order = VALUES(sort_order)'
        );
        foreach ($accs as [$slug, $ro, $en, $order]) {
            $insAcc->bind_param('sssi', $slug, $ro, $en, $order);
            $insAcc->execute();
        }
        $insAcc->close();

        // Default prices if none
        $countPrices = (int) $db->query('SELECT COUNT(*) AS c FROM prices')->fetch_assoc()['c'];
        if ($countPrices === 0) {
            $accRows = $db->query('SELECT id FROM accommodations ORDER BY sort_order');
            $insPrice = $db->prepare(
                'INSERT INTO prices (accommodation_id, label_ro, label_en, price_per_night, currency, min_nights)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $defaults = [
                ['Tarif pe noapte', 'Price per night', 800.00],
                ['Tarif pe noapte', 'Price per night', 450.00],
                ['Tarif pe noapte', 'Price per night', 550.00],
            ];
            $i = 0;
            while ($row = $accRows->fetch_assoc()) {
                $id = (int) $row['id'];
                [$lro, $len, $price] = $defaults[$i] ?? $defaults[0];
                $currency = 'RON';
                $min = 1;
                $insPrice->bind_param('issdsi', $id, $lro, $len, $price, $currency, $min);
                $insPrice->execute();
                $i++;
            }
            $insPrice->close();
        }

        $adminUser = (string) ($cfg['admin_user'] ?? 'admin');
        $adminPass = (string) ($cfg['admin_pass'] ?? '');
        if ($adminPass === '') {
            throw new RuntimeException('ADMIN_PASS missing in config');
        }
        $hash = password_hash($adminPass, PASSWORD_DEFAULT);
        $adminEmail = (string) ($cfg['admin_email'] ?? '');
        if ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $adminEmail = null;
        }
        $adminName = (string) ($cfg['admin_name'] ?? 'Administrator');
        // Prefer extended columns when present (after schema.sql / ensure_schema)
        $hasName = false;
        try {
            $chk = $db->query("SHOW COLUMNS FROM admins LIKE 'name'");
            $hasName = $chk && $chk->num_rows > 0;
        } catch (Throwable $e) {
            $hasName = false;
        }
        if ($hasName) {
            $insAdmin = $db->prepare(
                'INSERT INTO admins (username, password_hash, name, email, is_active)
                 VALUES (?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE
                   password_hash = VALUES(password_hash),
                   name = IF(name = \'\' OR name IS NULL, VALUES(name), name),
                   email = COALESCE(email, VALUES(email)),
                   is_active = 1'
            );
            $insAdmin->bind_param('ssss', $adminUser, $hash, $adminName, $adminEmail);
        } else {
            $insAdmin = $db->prepare(
                'INSERT INTO admins (username, password_hash) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)'
            );
            $insAdmin->bind_param('ss', $adminUser, $hash);
        }
        $insAdmin->execute();
        $insAdmin->close();

        $message = 'Instalare OK. Poți șterge sau proteja install.php. Autentifică-te la login.php';
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Install · Admin</title>
  <link rel="stylesheet" href="<?= pcr_h(pcr_admin_url('assets/admin.css')) ?>" />
</head>
<body class="admin">
  <div class="login-page">
    <form class="login-box" method="post">
      <h1>Install DB</h1>
      <p>Creează tabelele, cazările și utilizatorul admin din config.</p>
      <?php if ($message): ?><p class="flash flash--ok"><?= pcr_h($message) ?></p><?php endif; ?>
      <?php if ($error): ?><p class="flash flash--err"><?= pcr_h($error) ?></p><?php endif; ?>
      <input type="hidden" name="token" value="<?= pcr_h($tokenGiven) ?>" />
      <div class="actions">
        <button class="btn" type="submit">Rulează instalarea</button>
        <a class="btn btn-ghost" href="<?= pcr_h(pcr_admin_url('login.php')) ?>">Login</a>
      </div>
    </form>
  </div>
</body>
</html>
