<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/schema.php';
require_once dirname(__DIR__) . '/includes/reservation-actions.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

try {
    pcr_ensure_schema();
} catch (Throwable $e) {
    // continue
}

$db = pcr_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'decide' && $id > 0) {
            $do = strtolower(trim((string) ($_POST['do'] ?? '')));
            $req = $db->prepare('SELECT * FROM reservation_requests WHERE id = ?');
            $req->bind_param('i', $id);
            $req->execute();
            $row = $req->get_result()->fetch_assoc();
            $req->close();
            if (!$row) {
                throw new RuntimeException('Cererea nu există.');
            }
            if (!in_array($row['status'], ['pending', 'proposed'], true)) {
                throw new RuntimeException('Cererea nu mai este deschisă.');
            }
            $guestLang = (($row['guest_lang'] ?? 'ro') === 'en') ? 'en' : 'ro';
            $note = trim((string) ($_POST['admin_note'] ?? '')) ?: null;

            if ($do === 'accept') {
                pcr_reservation_accept($db, $row, $note);
                $fresh = $db->query('SELECT * FROM reservation_requests WHERE id = ' . $id)->fetch_assoc();
                pcr_notify_guest_decision($db, $fresh ?: $row, 'reservation_guest_accepted', $guestLang);
                pcr_flash('Rezervare acceptată. Oaspetele a fost notificat.');
            } elseif ($do === 'reject') {
                pcr_reservation_reject($db, $row, $note);
                $fresh = $db->query('SELECT * FROM reservation_requests WHERE id = ' . $id)->fetch_assoc();
                pcr_notify_guest_decision($db, $fresh ?: $row, 'reservation_guest_rejected', $guestLang);
                pcr_flash('Cerere respinsă. Oaspetele a fost notificat.');
            } else {
                throw new RuntimeException('Acțiune invalidă.');
            }
        }
        if ($action === 'status' && $id > 0) {
            $status = (string) ($_POST['status'] ?? 'pending');
            if (!in_array($status, ['pending', 'confirmed', 'rejected', 'cancelled', 'proposed'], true)) {
                throw new RuntimeException('Status invalid.');
            }
            $note = trim((string) ($_POST['admin_note'] ?? '')) ?: null;
            $req = $db->prepare('SELECT * FROM reservation_requests WHERE id = ?');
            $req->bind_param('i', $id);
            $req->execute();
            $row = $req->get_result()->fetch_assoc();
            $req->close();
            if (!$row) {
                throw new RuntimeException('Cererea nu există.');
            }
            $guestLang = (($row['guest_lang'] ?? 'ro') === 'en') ? 'en' : 'ro';

            if ($status === 'confirmed' && in_array($row['status'], ['pending', 'proposed'], true)) {
                pcr_reservation_accept($db, $row, $note);
                $fresh = $db->query('SELECT * FROM reservation_requests WHERE id = ' . $id)->fetch_assoc();
                pcr_notify_guest_decision($db, $fresh ?: $row, 'reservation_guest_accepted', $guestLang);
            } elseif ($status === 'rejected' && in_array($row['status'], ['pending', 'proposed'], true)) {
                pcr_reservation_reject($db, $row, $note);
                $fresh = $db->query('SELECT * FROM reservation_requests WHERE id = ' . $id)->fetch_assoc();
                pcr_notify_guest_decision($db, $fresh ?: $row, 'reservation_guest_rejected', $guestLang);
            } else {
                $stmt = $db->prepare('UPDATE reservation_requests SET status = ?, admin_note = ? WHERE id = ?');
                $stmt->bind_param('ssi', $status, $note, $id);
                $stmt->execute();
                $stmt->close();
            }
            pcr_flash('Cerere actualizată.');
        }
        if ($action === 'delete' && $id > 0) {
            $stmt = $db->prepare('DELETE FROM reservation_requests WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Cerere ștearsă.');
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    pcr_redirect(pcr_admin_url('reservations.php'));
}

$filter = (string) ($_GET['status'] ?? 'all');
$sql = 'SELECT r.*, a.name_ro AS acc_name,
               d.name AS decided_by_name, d.username AS decided_by_user, d.email AS decided_by_email
        FROM reservation_requests r
        LEFT JOIN accommodations a ON a.id = r.accommodation_id
        LEFT JOIN admins d ON d.id = r.decided_by';
if (in_array($filter, ['pending', 'confirmed', 'rejected', 'cancelled', 'proposed'], true)) {
    $sql .= " WHERE r.status = '" . $db->real_escape_string($filter) . "'";
}
$sql .= ' ORDER BY r.created_at DESC LIMIT 200';
$rows = $db->query($sql);

$pcrAccLabel = static function (array $r): string {
    if (!empty($r['booking_scope']) && (string) $r['booking_scope'] === 'complex') {
        return 'Întregul complex';
    }
    return (string) ($r['acc_name'] ?? 'Cazare nespecificată');
};

pcr_admin_header('Cereri de rezervare', 'reservations');
pcr_flash_render();
?>
<div class="panel">
  <div class="actions">
    <a class="btn <?= $filter === 'all' ? '' : 'btn-ghost' ?>" href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Toate</a>
    <a class="btn <?= $filter === 'pending' ? '' : 'btn-ghost' ?>" href="?status=pending">Pending</a>
    <a class="btn <?= $filter === 'proposed' ? '' : 'btn-ghost' ?>" href="?status=proposed">Proposed</a>
    <a class="btn <?= $filter === 'confirmed' ? '' : 'btn-ghost' ?>" href="?status=confirmed">Confirmed</a>
    <a class="btn <?= $filter === 'rejected' ? '' : 'btn-ghost' ?>" href="?status=rejected">Rejected</a>
  </div>
</div>

<?php while ($r = $rows->fetch_assoc()): ?>
  <div class="panel">
    <h2>#<?= (int) $r['id'] ?> · <?= pcr_h($r['guest_name']) ?>
      <span class="badge badge-<?= pcr_h($r['status']) ?>"><?= pcr_h($r['status']) ?></span>
    </h2>
    <p>
      <strong><?= pcr_h($pcrAccLabel($r)) ?></strong><br>
      <?= pcr_h($r['check_in']) ?> → <?= pcr_h($r['check_out']) ?> · <?= (int) $r['guests'] ?> oaspeți<br>
      <a href="mailto:<?= pcr_h($r['email']) ?>"><?= pcr_h($r['email']) ?></a>
      <?php if ($r['phone']): ?> · <a href="tel:<?= pcr_h($r['phone']) ?>"><?= pcr_h($r['phone']) ?></a><?php endif; ?>
    </p>
    <?php if (!empty($r['proposed_check_in'])): ?>
      <p class="hint">
        Propunere:
        <?= pcr_h($r['proposed_check_in']) ?> → <?= pcr_h($r['proposed_check_out']) ?>
        <?php if ($r['proposed_price'] !== null && $r['proposed_price'] !== ''): ?>
          · <?= pcr_h(number_format((float) $r['proposed_price'], 2)) ?> <?= pcr_h($r['proposed_currency'] ?? 'RON') ?>
        <?php endif; ?>
        <?php if (!empty($r['proposed_note'])): ?>
          <br><?= nl2br(pcr_h($r['proposed_note'])) ?>
        <?php endif; ?>
      </p>
    <?php endif; ?>
    <?php if ($r['message']): ?><p><?= nl2br(pcr_h($r['message'])) ?></p><?php endif; ?>
    <?php
      $acts = [];
      try {
          $aq = $db->prepare(
              'SELECT label_ro, quantity, unit_price, line_total, currency, unit
               FROM reservation_activities WHERE reservation_id = ? ORDER BY id'
          );
          $rid = (int) $r['id'];
          $aq->bind_param('i', $rid);
          $aq->execute();
          $ares = $aq->get_result();
          while ($a = $ares->fetch_assoc()) {
              $acts[] = $a;
          }
          $aq->close();
      } catch (Throwable $e) {
          $acts = [];
      }
    ?>
    <?php if ($acts): ?>
      <p><strong>Activități</strong></p>
      <ul>
        <?php foreach ($acts as $a): ?>
          <li>
            <?= pcr_h($a['label_ro']) ?>
            · ×<?= (int) $a['quantity'] ?>
            · <?= pcr_h(number_format((float) $a['line_total'], 2)) ?> <?= pcr_h($a['currency']) ?>
            <span class="muted">(<?= pcr_h($a['unit']) ?>)</span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <?php if (in_array($r['status'], ['pending', 'proposed'], true)): ?>
      <div class="actions" style="margin-bottom:0.75rem">
        <?php if (!empty($r['action_token'])): ?>
          <a class="btn" href="<?= pcr_h(pcr_admin_url('reservation-decide.php?token=' . rawurlencode($r['action_token']) . '&do=accept')) ?>">Acceptă</a>
          <a class="btn btn-danger" href="<?= pcr_h(pcr_admin_url('reservation-decide.php?token=' . rawurlencode($r['action_token']) . '&do=reject')) ?>">Respinge</a>
          <a class="btn btn-ghost" href="<?= pcr_h(pcr_admin_url('reservation-decide.php?token=' . rawurlencode($r['action_token']) . '&do=propose')) ?>">Propune altă dată / preț</a>
        <?php else: ?>
          <form method="post" style="display:inline">
            <input type="hidden" name="action" value="decide" />
            <input type="hidden" name="do" value="accept" />
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
            <button class="btn" type="submit">Acceptă</button>
          </form>
          <form method="post" style="display:inline" onsubmit="return confirm('Respingi cererea?')">
            <input type="hidden" name="action" value="decide" />
            <input type="hidden" name="do" value="reject" />
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
            <button class="btn btn-danger" type="submit">Respinge</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="status" />
      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
      <label>Status
        <select name="status">
          <?php foreach (['pending', 'proposed', 'confirmed', 'rejected', 'cancelled'] as $st): ?>
            <option value="<?= $st ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label style="grid-column: span 2">Notă admin
        <input name="admin_note" value="<?= pcr_h($r['admin_note'] ?? '') ?>" />
      </label>
      <div class="actions" style="grid-column:1/-1">
        <button class="btn" type="submit">Salvează</button>
      </div>
    </form>
    <form method="post" onsubmit="return confirm('Ștergi cererea?')" style="margin-top:0.5rem">
      <input type="hidden" name="action" value="delete" />
      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
      <button class="btn btn-danger" type="submit">Șterge</button>
    </form>
    <p class="muted">Primită: <?= pcr_h($r['created_at']) ?></p>
    <?php if (!empty($r['decided_by']) || !empty($r['decided_at'])): ?>
      <p class="muted">
        Decizie:
        <?php
          $who = trim((string) ($r['decided_by_name'] ?? ''));
          if ($who === '') {
              $who = (string) ($r['decided_by_user'] ?? '');
          }
          echo $who !== '' ? pcr_h($who) : 'admin #' . (int) $r['decided_by'];
          if (!empty($r['decided_by_email'])) {
              echo ' · ' . pcr_h($r['decided_by_email']);
          }
          if (!empty($r['decided_at'])) {
              echo ' · ' . pcr_h($r['decided_at']);
          }
        ?>
      </p>
    <?php endif; ?>
  </div>
<?php endwhile; ?>
<?php pcr_admin_footer(); ?>
