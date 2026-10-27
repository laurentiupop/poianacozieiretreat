<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$db = pcr_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'status' && $id > 0) {
            $status = (string) ($_POST['status'] ?? 'pending');
            if (!in_array($status, ['pending', 'confirmed', 'rejected', 'cancelled'], true)) {
                throw new RuntimeException('Status invalid.');
            }
            $note = trim((string) ($_POST['admin_note'] ?? '')) ?: null;
            $stmt = $db->prepare('UPDATE reservation_requests SET status = ?, admin_note = ? WHERE id = ?');
            $stmt->bind_param('ssi', $status, $note, $id);
            $stmt->execute();
            $stmt->close();

            // When confirming, block calendar dates
            if ($status === 'confirmed') {
                $req = $db->prepare('SELECT accommodation_id, check_in, check_out, guest_name FROM reservation_requests WHERE id = ?');
                $req->bind_param('i', $id);
                $req->execute();
                $row = $req->get_result()->fetch_assoc();
                $req->close();
                if ($row && $row['accommodation_id']) {
                    $accId = (int) $row['accommodation_id'];
                    $start = $row['check_in'];
                    $end = date('Y-m-d', strtotime($row['check_out'] . ' -1 day'));
                    if ($end >= $start) {
                        $noteCal = 'Rezervare #' . $id . ' · ' . $row['guest_name'];
                        $st = 'booked';
                        $ins = $db->prepare(
                            'INSERT INTO calendar_blocks (accommodation_id, start_date, end_date, status, note) VALUES (?, ?, ?, ?, ?)'
                        );
                        $ins->bind_param('issss', $accId, $start, $end, $st, $noteCal);
                        $ins->execute();
                        $ins->close();
                    }
                }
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
$sql = 'SELECT r.*, a.name_ro AS acc_name
        FROM reservation_requests r
        LEFT JOIN accommodations a ON a.id = r.accommodation_id';
if (in_array($filter, ['pending', 'confirmed', 'rejected', 'cancelled'], true)) {
    $sql .= " WHERE r.status = '" . $db->real_escape_string($filter) . "'";
}
$sql .= ' ORDER BY r.created_at DESC LIMIT 200';
$rows = $db->query($sql);

pcr_admin_header('Cereri de rezervare', 'reservations');
pcr_flash_render();
?>
<div class="panel">
  <div class="actions">
    <a class="btn <?= $filter === 'all' ? '' : 'btn-ghost' ?>" href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Toate</a>
    <a class="btn <?= $filter === 'pending' ? '' : 'btn-ghost' ?>" href="?status=pending">Pending</a>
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
      <strong><?= pcr_h($r['acc_name'] ?? 'Cazare nespecificată') ?></strong><br>
      <?= pcr_h($r['check_in']) ?> → <?= pcr_h($r['check_out']) ?> · <?= (int) $r['guests'] ?> oaspeți<br>
      <a href="mailto:<?= pcr_h($r['email']) ?>"><?= pcr_h($r['email']) ?></a>
      <?php if ($r['phone']): ?> · <a href="tel:<?= pcr_h($r['phone']) ?>"><?= pcr_h($r['phone']) ?></a><?php endif; ?>
    </p>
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
    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="status" />
      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
      <label>Status
        <select name="status">
          <?php foreach (['pending', 'confirmed', 'rejected', 'cancelled'] as $st): ?>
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
  </div>
<?php endwhile; ?>
<?php pcr_admin_footer(); ?>
