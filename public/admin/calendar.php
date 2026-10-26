<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$db = pcr_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $accId = (int) ($_POST['accommodation_id'] ?? 0);
            $start = (string) ($_POST['start_date'] ?? '');
            $end = (string) ($_POST['end_date'] ?? '');
            $status = (string) ($_POST['status'] ?? 'blocked');
            $note = trim((string) ($_POST['note'] ?? '')) ?: null;
            if (!in_array($status, ['blocked', 'booked', 'hold'], true)) {
                $status = 'blocked';
            }
            if ($accId < 1 || $start === '' || $end === '' || $end < $start) {
                throw new RuntimeException('Verifică cazarea și intervalul de date.');
            }
            $stmt = $db->prepare(
                'INSERT INTO calendar_blocks (accommodation_id, start_date, end_date, status, note) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('issss', $accId, $start, $end, $status, $note);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Interval adăugat în calendar.');
        }
        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $db->prepare('DELETE FROM calendar_blocks WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Interval șters.');
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    $q = http_build_query([
        'acc' => $_POST['accommodation_id'] ?? '',
        'ym' => $_POST['ym'] ?? '',
    ]);
    pcr_redirect(pcr_admin_url('calendar.php' . ($q ? ('?' . $q) : '')));
}

$accommodations = $db->query('SELECT id, name_ro FROM accommodations WHERE is_active = 1 ORDER BY sort_order')->fetch_all(MYSQLI_ASSOC);
$accId = (int) ($_GET['acc'] ?? ($accommodations[0]['id'] ?? 0));
$ym = (string) ($_GET['ym'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
    $ym = date('Y-m');
}
$monthStart = $ym . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

$blocks = [];
if ($accId > 0) {
    $stmt = $db->prepare(
        'SELECT * FROM calendar_blocks
         WHERE accommodation_id = ?
           AND start_date <= ?
           AND end_date >= ?
         ORDER BY start_date'
    );
    $stmt->bind_param('iss', $accId, $monthEnd, $monthStart);
    $stmt->execute();
    $blocks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

function pcr_day_status(string $day, array $blocks): ?string
{
    foreach ($blocks as $b) {
        if ($day >= $b['start_date'] && $day <= $b['end_date']) {
            return $b['status'];
        }
    }
    return null;
}

$prev = date('Y-m', strtotime($monthStart . ' -1 month'));
$next = date('Y-m', strtotime($monthStart . ' +1 month'));
$startWeekday = (int) date('N', strtotime($monthStart)); // 1 Mon
$daysInMonth = (int) date('t', strtotime($monthStart));

pcr_admin_header('Calendar rezervări', 'calendar');
pcr_flash_render();
?>
<div class="panel">
  <form method="get" class="form-grid">
    <label>Cazare
      <select name="acc" onchange="this.form.submit()">
        <?php foreach ($accommodations as $a): ?>
          <option value="<?= (int) $a['id'] ?>" <?= (int) $a['id'] === $accId ? 'selected' : '' ?>><?= pcr_h($a['name_ro']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Lună
      <input type="month" name="ym" value="<?= pcr_h($ym) ?>" onchange="this.form.submit()" />
    </label>
  </form>
  <div class="actions">
    <a class="btn btn-ghost" href="<?= pcr_h(pcr_admin_url('calendar.php?acc=' . $accId . '&ym=' . $prev)) ?>">← Luna anterioară</a>
    <a class="btn btn-ghost" href="<?= pcr_h(pcr_admin_url('calendar.php?acc=' . $accId . '&ym=' . $next)) ?>">Luna următoare →</a>
  </div>
</div>

<div class="panel">
  <h2><?= pcr_h(date('F Y', strtotime($monthStart))) ?></h2>
  <div class="cal-grid">
    <?php foreach (['Lu','Ma','Mi','Jo','Vi','Sâ','Du'] as $d): ?>
      <div class="cal-head"><?= $d ?></div>
    <?php endforeach; ?>
    <?php for ($i = 1; $i < $startWeekday; $i++): ?>
      <div class="cal-day is-muted"></div>
    <?php endfor; ?>
    <?php for ($day = 1; $day <= $daysInMonth; $day++):
        $date = sprintf('%s-%02d', $ym, $day);
        $status = pcr_day_status($date, $blocks);
        $cls = $status ? ' is-' . $status : '';
        ?>
      <div class="cal-day<?= $cls ?>">
        <strong><?= $day ?></strong>
        <?php if ($status): ?><span><?= pcr_h($status) ?></span><?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>
  <p class="muted">Culori: blocked (indisponibil), booked (rezervat), hold (opțiune).</p>
</div>

<div class="panel">
  <h2>Adaugă interval</h2>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="add" />
    <input type="hidden" name="ym" value="<?= pcr_h($ym) ?>" />
    <label>Cazare
      <select name="accommodation_id">
        <?php foreach ($accommodations as $a): ?>
          <option value="<?= (int) $a['id'] ?>" <?= (int) $a['id'] === $accId ? 'selected' : '' ?>><?= pcr_h($a['name_ro']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>De la <input type="date" name="start_date" required /></label>
    <label>Până la <input type="date" name="end_date" required /></label>
    <label>Status
      <select name="status">
        <option value="blocked">blocked</option>
        <option value="booked">booked</option>
        <option value="hold">hold</option>
      </select>
    </label>
    <label>Notă <input name="note" maxlength="255" /></label>
    <div class="actions" style="grid-column:1/-1">
      <button class="btn" type="submit">Adaugă</button>
    </div>
  </form>
</div>

<div class="panel">
  <h2>Intervale în luna curentă</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Interval</th><th>Status</th><th>Notă</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($blocks as $b): ?>
        <tr>
          <td><?= pcr_h($b['start_date']) ?> → <?= pcr_h($b['end_date']) ?></td>
          <td><span class="badge"><?= pcr_h($b['status']) ?></span></td>
          <td><?= pcr_h($b['note'] ?? '') ?></td>
          <td>
            <form method="post" onsubmit="return confirm('Ștergi intervalul?')">
              <input type="hidden" name="action" value="delete" />
              <input type="hidden" name="id" value="<?= (int) $b['id'] ?>" />
              <input type="hidden" name="accommodation_id" value="<?= $accId ?>" />
              <input type="hidden" name="ym" value="<?= pcr_h($ym) ?>" />
              <button class="btn btn-danger" type="submit">Șterge</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php pcr_admin_footer(); ?>
