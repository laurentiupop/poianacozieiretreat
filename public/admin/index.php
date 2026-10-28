<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/settings.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$db = pcr_db();
$pending = (int) $db->query("SELECT COUNT(*) AS c FROM reservation_requests WHERE status = 'pending'")->fetch_assoc()['c'];
$confirmed = (int) $db->query("SELECT COUNT(*) AS c FROM reservation_requests WHERE status = 'confirmed'")->fetch_assoc()['c'];
$acc = (int) $db->query('SELECT COUNT(*) AS c FROM accommodations WHERE is_active = 1')->fetch_assoc()['c'];
$blocks = (int) $db->query('SELECT COUNT(*) AS c FROM calendar_blocks WHERE end_date >= CURDATE()')->fetch_assoc()['c'];
$underConstruction = pcr_under_construction_enabled();

$recent = $db->query(
    "SELECT r.*, a.name_ro AS acc_name
     FROM reservation_requests r
     LEFT JOIN accommodations a ON a.id = r.accommodation_id
     ORDER BY r.created_at DESC LIMIT 8"
);

$pcrAccLabel = static function (array $row): string {
    if (!empty($row['booking_scope']) && (string) $row['booking_scope'] === 'complex') {
        return 'Întregul complex';
    }
    return (string) ($row['acc_name'] ?? '—');
};

pcr_admin_header('Dashboard', 'dashboard');
pcr_flash_render();
?>
<p class="hint" style="margin:-0.25rem 0 1.1rem">
  Ghid de folosire (client + admin):
  <a href="<?= pcr_h(pcr_admin_url('docs.php')) ?>"><strong>Documentație →</strong></a>
</p>
<div class="cards">
  <div class="card"><strong><?= $pending ?></strong><span>Cereri în așteptare</span></div>
  <div class="card"><strong><?= $confirmed ?></strong><span>Confirmate</span></div>
  <div class="card"><strong><?= $acc ?></strong><span>Cazări active</span></div>
  <div class="card"><strong><?= $blocks ?></strong><span>Blocări calendar (viitoare)</span></div>
  <div class="card">
    <strong><?= $underConstruction ? 'ON' : 'OFF' ?></strong>
    <span>În construcție (production)</span>
    <div style="margin-top:0.55rem">
      <a href="<?= pcr_h(pcr_admin_url('settings.php')) ?>">Setări →</a>
      <?php if ($underConstruction): ?>
        · <a href="/?site_preview=1" target="_blank" rel="noopener">Previzualizare site</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="panel">
  <h2>Ultimele cereri</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Data</th><th>Oaspete</th><th>Cazare</th><th>Perioadă</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($row = $recent->fetch_assoc()): ?>
        <tr>
          <td><?= pcr_h(substr((string) $row['created_at'], 0, 16)) ?></td>
          <td><?= pcr_h($row['guest_name']) ?><br><span class="muted"><?= pcr_h($row['email']) ?></span></td>
          <td><?= pcr_h($pcrAccLabel($row)) ?></td>
          <td><?= pcr_h($row['check_in']) ?> → <?= pcr_h($row['check_out']) ?></td>
          <td><span class="badge badge-<?= pcr_h($row['status']) ?>"><?= pcr_h($row['status']) ?></span></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <div class="actions">
    <a class="btn" href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Vezi toate cererile</a>
  </div>
</div>
<?php pcr_admin_footer(); ?>
