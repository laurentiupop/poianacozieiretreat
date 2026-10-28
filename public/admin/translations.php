<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/i18n-store.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$siteRoot = rtrim(
    ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'poianacozieiretreat.ro')
    . pcr_base_path(),
    '/'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'rebuild') {
            $pending = pcr_i18n_sync_missing();
            $pendingCount = array_sum(array_map('count', $pending));
            if ($pendingCount === 0) {
                pcr_flash('Toate limbile sunt complete — nu era nimic de tradus.');
            } else {
                $result = pcr_i18n_translate_pending($pending);
                $msg = 'Am completat ' . $result['translated'] . ' texte pe server.';
                if ($result['errors']) {
                    $msg .= ' Unele au eșuat (' . count($result['errors']) . ').';
                    pcr_flash($msg . ' ' . $result['errors'][0], 'err');
                } else {
                    pcr_flash($msg);
                }
            }
        } elseif ($action === 'upsert') {
            $key = (string) ($_POST['key'] ?? '');
            $ro = (string) ($_POST['ro'] ?? '');
            $en = (string) ($_POST['en'] ?? '');
            $result = pcr_i18n_upsert_and_translate($key, $ro, $en);
            $msg = 'Text salvat și tradus în celelalte limbi (' . $result['translated'] . ' actualizări).';
            if ($result['errors']) {
                pcr_flash($msg . ' Atenție: ' . $result['errors'][0], 'err');
            } else {
                pcr_flash($msg);
            }
        } else {
            throw new RuntimeException('Acțiune necunoscută.');
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    pcr_redirect(pcr_admin_url('translations.php'));
}

$status = pcr_i18n_status();
$base = pcr_i18n_load('ro');
$baseCount = count($base);
$dirWritable = is_dir(pcr_i18n_dir()) ? is_writable(pcr_i18n_dir()) : is_writable(dirname(pcr_i18n_dir()));

pcr_admin_header('Traduceri', 'translations');
pcr_flash_render();
?>
<div class="panel">
  <p class="hint">
    Textele din meniu, butoane și mesaje pe site. Le poți completa pe server:
    adaugi textul în română (și engleză), iar sistemul generează celelalte limbi.
    Site-ul încarcă aceste fișiere live — după regenerare, reîncarcă pagina publică.
  </p>

  <?php if (!$dirWritable): ?>
    <p class="flash flash--err">
      Folderul <code>i18n/</code> nu poate fi scris pe server. Contactează echipa tehnică pentru drepturi de scriere.
    </p>
  <?php endif; ?>

  <h2>Status limbi</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Limbă</th>
          <th>Texte</th>
          <th>Ultima modificare</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($status as $row): ?>
          <tr>
            <td><strong><?= pcr_h(strtoupper($row['lang'])) ?></strong></td>
            <td>
              <?= (int) $row['keys'] ?>
              <?php if ($baseCount > 0 && (int) $row['keys'] < $baseCount): ?>
                <span class="badge badge-rejected">lipsesc <?= $baseCount - (int) $row['keys'] ?></span>
              <?php elseif ($baseCount > 0): ?>
                <span class="badge badge-confirmed">complet</span>
              <?php endif; ?>
            </td>
            <td>
              <?= $row['mtime'] ? pcr_h(date('Y-m-d H:i', $row['mtime'])) : '—' ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <form method="post" style="margin-top:1rem" onsubmit="return confirm('Completez textele lipsă în toate limbile? Poate dura 1–2 minute.');">
    <input type="hidden" name="action" value="rebuild" />
    <button class="btn" type="submit" <?= $dirWritable ? '' : 'disabled' ?>>
      Completează traducerile lipsă pe server
    </button>
  </form>
  <p class="hint" style="margin-top:0.65rem">
    Compară cu româna, copiază engleza unde lipsește ceva, apoi traduce automat în IT, HU, DE, FR, ZH, BG, EL, SR.
  </p>
</div>

<div class="panel" style="margin-top:1.25rem">
  <h2>Adaugă sau actualizează un text</h2>
  <p class="hint">
    Exemplu cheie: <code>locationTitle</code>. După salvare, celelalte limbi se genereză automat.
  </p>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="upsert" />
    <label>
      <span>Cheie (cod intern)</span>
      <input name="key" required pattern="[A-Za-z_][A-Za-z0-9_]*" placeholder="locationTitle" <?= $dirWritable ? '' : 'disabled' ?> />
    </label>
    <label class="full">
      <span>Română</span>
      <textarea name="ro" rows="3" required <?= $dirWritable ? '' : 'disabled' ?>></textarea>
    </label>
    <label class="full">
      <span>Engleză (recomandat)</span>
      <textarea name="en" rows="3" placeholder="If empty, Romanian is used as source" <?= $dirWritable ? '' : 'disabled' ?>></textarea>
    </label>
    <div class="full">
      <button class="btn" type="submit" <?= $dirWritable ? '' : 'disabled' ?>>Salvează și traduce</button>
    </div>
  </form>
</div>

<div class="panel" style="margin-top:1.25rem">
  <h2>Verificare pe site</h2>
  <ul class="docs-tips">
    <li>Deschide site-ul public și schimbă limba din bara de sus.</li>
    <li>Dacă vezi text vechi, reîncarcă pagina (sau închide tab-ul și redeschide).</li>
    <li>
      Fișiere pe server:
      <a href="<?= pcr_h($siteRoot . '/i18n/ro.json') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/i18n/ro.json') ?></a>
    </li>
  </ul>
  <p class="hint">
    Un deploy nou din proiectul local poate rescrie aceste fișiere cu versiunea din git.
    După ce traduci pe server, spune echipei tehnice să preia modificările în proiect, ca să nu se piardă.
  </p>
</div>
<?php pcr_admin_footer(); ?>
