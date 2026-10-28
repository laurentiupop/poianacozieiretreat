<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/reservation-actions.php';
require_once __DIR__ . '/layout.php';

try {
    pcr_ensure_schema();
} catch (Throwable $e) {
    // continue
}

$db = pcr_db();
$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$do = strtolower(trim((string) ($_GET['do'] ?? $_POST['do'] ?? '')));
$row = pcr_find_reservation_by_token($db, $token);

if (!$row) {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="ro"><head><meta charset="UTF-8"><title>Link invalid</title>';
    echo '<link rel="stylesheet" href="' . pcr_h(pcr_admin_url('assets/admin.css')) . '"></head><body class="admin">';
    echo '<main class="admin-main"><div class="panel"><h1>Link invalid sau expirat</h1>';
    echo '<p>Cererea nu a fost găsită sau a fost deja procesată. <a href="' . pcr_h(pcr_admin_url('login.php')) . '">Autentificare admin</a></p>';
    echo '</div></main></body></html>';
    exit;
}

if (!pcr_admin_auto_login()) {
    pcr_flash('Nu există cont admin pentru autentificare automată.', 'err');
    pcr_redirect(pcr_admin_url('login.php'));
}

$id = (int) $row['id'];
$status = (string) $row['status'];
$openStatuses = ['pending', 'proposed'];
$error = null;
$done = null;

$guestLang = (($row['guest_lang'] ?? 'ro') === 'en') ? 'en' : 'ro';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = strtolower(trim((string) ($_POST['do'] ?? $do)));
    try {
        if (!in_array($status, $openStatuses, true) && !in_array($do, ['accept', 'reject', 'propose'], true)) {
            throw new RuntimeException('Cererea nu mai este deschisă.');
        }
        if (!in_array($status, $openStatuses, true)) {
            throw new RuntimeException('Cererea a fost deja decisă (' . $status . ').');
        }

        if ($do === 'accept') {
            pcr_reservation_accept($db, $row, trim((string) ($_POST['admin_note'] ?? '')) ?: null);
            $fresh = $db->query('SELECT * FROM reservation_requests WHERE id = ' . $id)->fetch_assoc();
            pcr_notify_guest_decision($db, $fresh ?: $row, 'reservation_guest_accepted', $guestLang);
            $done = 'accepted';
            pcr_flash('Rezervare acceptată. Oaspetele a fost notificat pe email.');
            pcr_redirect(pcr_admin_url('reservations.php?status=confirmed'));
        }

        if ($do === 'reject') {
            pcr_reservation_reject($db, $row, trim((string) ($_POST['admin_note'] ?? '')) ?: null);
            $fresh = $db->query('SELECT * FROM reservation_requests WHERE id = ' . $id)->fetch_assoc();
            pcr_notify_guest_decision($db, $fresh ?: $row, 'reservation_guest_rejected', $guestLang);
            $done = 'rejected';
            pcr_flash('Cerere respinsă. Oaspetele a fost notificat pe email.');
            pcr_redirect(pcr_admin_url('reservations.php?status=rejected'));
        }

        if ($do === 'propose') {
            $pin = (string) ($_POST['proposed_check_in'] ?? '');
            $pout = (string) ($_POST['proposed_check_out'] ?? '');
            $priceRaw = trim((string) ($_POST['proposed_price'] ?? ''));
            $currency = strtoupper(trim((string) ($_POST['proposed_currency'] ?? 'RON'))) ?: 'RON';
            $pnote = trim((string) ($_POST['proposed_note'] ?? ''));
            $adminNote = trim((string) ($_POST['admin_note'] ?? '')) ?: null;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pin) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $pout) || $pout <= $pin) {
                throw new RuntimeException('Completează un interval valid pentru propunere.');
            }
            $price = $priceRaw !== '' ? (float) $priceRaw : null;
            pcr_reservation_propose($db, $row, $pin, $pout, $price, $currency, $pnote, $adminNote);
            $fresh = $db->query('SELECT * FROM reservation_requests WHERE id = ' . $id)->fetch_assoc();
            pcr_notify_guest_decision($db, $fresh ?: $row, 'reservation_guest_proposed', $guestLang);
            pcr_flash('Propunerea a fost trimisă oaspetelui pe email.');
            pcr_redirect(pcr_admin_url('reservations.php?status=proposed'));
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

// One-click from email: show confirm form rather than mutating on bare GET
$showPropose = $do === 'propose';
$showAcceptConfirm = $do === 'accept';
$showRejectConfirm = $do === 'reject';

$accName = 'Cazare';
if (!empty($row['booking_scope']) && (string) $row['booking_scope'] === 'complex') {
    $accName = 'Întregul complex';
} elseif (!empty($row['accommodation_id'])) {
    $aid = (int) $row['accommodation_id'];
    $st = $db->prepare('SELECT name_ro FROM accommodations WHERE id = ?');
    $st->bind_param('i', $aid);
    $st->execute();
    $acc = $st->get_result()->fetch_assoc();
    $st->close();
    if ($acc) {
        $accName = (string) $acc['name_ro'];
    }
}

pcr_admin_header('Decizie rezervare #' . $id, 'reservations');
pcr_flash_render();
?>
<?php if ($error): ?>
  <p class="flash flash--err"><?= pcr_h($error) ?></p>
<?php endif; ?>

<div class="panel">
  <h2>#<?= $id ?> · <?= pcr_h($row['guest_name']) ?>
    <span class="badge badge-<?= pcr_h($status) ?>"><?= pcr_h($status) ?></span>
  </h2>
  <p>
    <strong><?= pcr_h($accName) ?></strong><br>
    <?= pcr_h($row['check_in']) ?> → <?= pcr_h($row['check_out']) ?> · <?= (int) $row['guests'] ?> oaspeți<br>
    <a href="mailto:<?= pcr_h($row['email']) ?>"><?= pcr_h($row['email']) ?></a>
    <?php if (!empty($row['phone'])): ?> · <?= pcr_h($row['phone']) ?><?php endif; ?>
  </p>
  <?php if (!empty($row['message'])): ?>
    <p><?= nl2br(pcr_h($row['message'])) ?></p>
  <?php endif; ?>
  <?php if (!empty($row['proposed_check_in'])): ?>
    <p class="hint">
      Propunere existentă:
      <?= pcr_h($row['proposed_check_in']) ?> → <?= pcr_h($row['proposed_check_out']) ?>
      <?php if ($row['proposed_price'] !== null): ?>
        · <?= pcr_h(number_format((float) $row['proposed_price'], 2)) ?> <?= pcr_h($row['proposed_currency'] ?? 'RON') ?>
      <?php endif; ?>
    </p>
  <?php endif; ?>
</div>

<?php if (!in_array($status, $openStatuses, true)): ?>
  <div class="panel">
    <p>Această cerere este deja <strong><?= pcr_h($status) ?></strong>.</p>
    <a class="btn" href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Înapoi la cereri</a>
  </div>
<?php elseif ($showPropose): ?>
  <div class="panel">
    <h2>Propune altă dată sau preț</h2>
    <form method="post" class="form-grid">
      <input type="hidden" name="token" value="<?= pcr_h($token) ?>" />
      <input type="hidden" name="do" value="propose" />
      <label>Check-in propus
        <input type="date" name="proposed_check_in" required value="<?= pcr_h($row['proposed_check_in'] ?: $row['check_in']) ?>" />
      </label>
      <label>Check-out propus
        <input type="date" name="proposed_check_out" required value="<?= pcr_h($row['proposed_check_out'] ?: $row['check_out']) ?>" />
      </label>
      <label>Preț propus (opțional)
        <input type="number" step="0.01" min="0" name="proposed_price" value="<?= pcr_h($row['proposed_price'] ?? '') ?>" placeholder="ex. 450" />
      </label>
      <label>Monedă
        <input name="proposed_currency" value="<?= pcr_h($row['proposed_currency'] ?: 'RON') ?>" maxlength="3" />
      </label>
      <label style="grid-column:1/-1">Mesaj către oaspete
        <textarea name="proposed_note" rows="4" placeholder="Explică pe scurt alternativa…"><?= pcr_h($row['proposed_note'] ?? '') ?></textarea>
      </label>
      <label style="grid-column:1/-1">Notă internă (opțional)
        <input name="admin_note" value="<?= pcr_h($row['admin_note'] ?? '') ?>" />
      </label>
      <div class="actions" style="grid-column:1/-1">
        <button class="btn" type="submit">Trimite propunerea pe email</button>
        <a class="btn btn-ghost" href="?token=<?= pcr_h(rawurlencode($token)) ?>">Înapoi</a>
      </div>
    </form>
  </div>
<?php elseif ($showAcceptConfirm): ?>
  <div class="panel">
    <h2>Confirmă acceptarea</h2>
    <p>Oaspetele va primi email de confirmare, iar intervalul va fi blocat în calendar.</p>
    <form method="post" class="form-grid">
      <input type="hidden" name="token" value="<?= pcr_h($token) ?>" />
      <input type="hidden" name="do" value="accept" />
      <label style="grid-column:1/-1">Notă internă (opțional)
        <input name="admin_note" value="<?= pcr_h($row['admin_note'] ?? '') ?>" />
      </label>
      <div class="actions" style="grid-column:1/-1">
        <button class="btn" type="submit">Acceptă rezervarea</button>
        <a class="btn btn-ghost" href="?token=<?= pcr_h(rawurlencode($token)) ?>">Anulează</a>
      </div>
    </form>
  </div>
<?php elseif ($showRejectConfirm): ?>
  <div class="panel">
    <h2>Confirmă respingerea</h2>
    <p>Oaspetele va primi un email că perioada nu poate fi confirmată.</p>
    <form method="post" class="form-grid">
      <input type="hidden" name="token" value="<?= pcr_h($token) ?>" />
      <input type="hidden" name="do" value="reject" />
      <label style="grid-column:1/-1">Notă internă (opțional)
        <input name="admin_note" value="<?= pcr_h($row['admin_note'] ?? '') ?>" />
      </label>
      <div class="actions" style="grid-column:1/-1">
        <button class="btn btn-danger" type="submit">Respinge cererea</button>
        <a class="btn btn-ghost" href="?token=<?= pcr_h(rawurlencode($token)) ?>">Anulează</a>
      </div>
    </form>
  </div>
<?php else: ?>
  <div class="panel">
    <h2>Alege o acțiune</h2>
    <p class="hint">Ai fost autentificat automat din linkul din email. Alege cum răspunzi la cerere:</p>
    <div class="actions">
      <a class="btn" href="?token=<?= pcr_h(rawurlencode($token)) ?>&amp;do=accept">Acceptă</a>
      <a class="btn btn-danger" href="?token=<?= pcr_h(rawurlencode($token)) ?>&amp;do=reject">Respinge</a>
      <a class="btn btn-ghost" href="?token=<?= pcr_h(rawurlencode($token)) ?>&amp;do=propose">Propune altă dată / preț</a>
      <a class="btn btn-ghost" href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Toate cererile</a>
    </div>
  </div>
<?php endif; ?>
<?php pcr_admin_footer(); ?>
