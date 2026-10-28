<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/settings.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$db = pcr_db();
pcr_ensure_site_settings($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_construction') {
            $enabled = isset($_POST['under_construction']) ? '1' : '0';
            $message = trim((string) ($_POST['under_construction_message'] ?? ''));
            if (mb_strlen($message) > 500) {
                throw new RuntimeException('Mesajul este prea lung (max. 500 caractere).');
            }
            pcr_setting_set('under_construction', $enabled);
            pcr_setting_set('under_construction_message', $message);
            pcr_flash(
                $enabled === '1'
                    ? 'Modul „în construcție” este ACTIV pe site-ul public (production).'
                    : 'Modul „în construcție” este dezactivat — site-ul public este vizibil.'
            );
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    pcr_redirect(pcr_admin_url('settings.php'));
}

$enabled = pcr_under_construction_enabled();
$message = pcr_setting_get('under_construction_message', '');

pcr_admin_header('Setări site', 'settings');
pcr_flash_render();
?>
<div class="panel">
  <h2>Mod „în construcție” (production)</h2>
  <p class="hint">
    Când este activ, <strong>oricine</strong> pe <strong>poianacozieiretreat.ro</strong> vede pagina
    „În construcție” (inclusiv dacă ești logat în admin). Panoul <code>/admin</code> rămâne accesibil.
    Pentru a vedea site-ul real cât timp poarta e activă, folosește linkul de previzualizare de mai jos
    (necesită login admin). Site-ul de test (<code>/test/</code>) nu este afectat.
  </p>
  <p>
    Status actual:
    <?php if ($enabled): ?>
      <span class="badge badge-rejected">ACTIV — site public = pagină în construcție</span>
    <?php else: ?>
      <span class="badge badge-confirmed">Dezactivat — site public deschis</span>
    <?php endif; ?>
  </p>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="save_construction" />
    <label class="check-row" style="grid-column:1/-1">
      <input type="checkbox" name="under_construction" value="1" <?= $enabled ? 'checked' : '' ?> />
      Activează pagina „În construcție” pe production
    </label>
    <label style="grid-column:1/-1">Mesaj pe pagină (opțional)
      <textarea name="under_construction_message" rows="3" maxlength="500" placeholder="Site-ul este în construcție. Revenim în curând…"><?= pcr_h($message) ?></textarea>
    </label>
    <div class="actions" style="grid-column:1/-1">
      <button class="btn" type="submit">Salvează</button>
      <a class="btn btn-ghost" href="/" target="_blank" rel="noopener">Deschide site-ul public</a>
      <?php if ($enabled): ?>
        <a class="btn btn-ghost" href="/?site_preview=1" target="_blank" rel="noopener">Previzualizează site-ul (admin)</a>
      <?php endif; ?>
    </div>
  </form>
</div>
<?php pcr_admin_footer(); ?>
