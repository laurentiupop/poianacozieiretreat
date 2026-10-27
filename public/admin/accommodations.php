<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/schema.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$db = pcr_db();
try {
    pcr_ensure_schema($db);
} catch (Throwable $e) {
    // ignore
}

function pcr_features_to_text(?string $raw): string
{
    return trim((string) $raw);
}

function pcr_slugify_name(string $name): string
{
    $map = [
        'ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't',
        'Ă' => 'a', 'Â' => 'a', 'Î' => 'i', 'Ș' => 's', 'Ş' => 's', 'Ț' => 't', 'Ţ' => 't',
    ];
    $name = strtr($name, $map);
    $name = strtolower($name);
    $name = preg_replace('/[^a-z0-9]+/', '-', $name) ?: '';
    return trim($name, '-');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) ($_POST['slug'] ?? '')))) ?: '';
            $nameRo = trim((string) ($_POST['name_ro'] ?? ''));
            $nameEn = trim((string) ($_POST['name_en'] ?? ''));
            $leadRo = trim((string) ($_POST['lead_ro'] ?? ''));
            $leadEn = trim((string) ($_POST['lead_en'] ?? ''));
            $bodyRo = trim((string) ($_POST['body_ro'] ?? ''));
            $bodyEn = trim((string) ($_POST['body_en'] ?? ''));
            $featuresRo = pcr_features_to_text((string) ($_POST['features_ro'] ?? ''));
            $featuresEn = pcr_features_to_text((string) ($_POST['features_en'] ?? ''));
            $aboutRo = trim((string) ($_POST['about_title_ro'] ?? ''));
            $aboutEn = trim((string) ($_POST['about_title_en'] ?? ''));
            $sort = (int) ($_POST['sort_order'] ?? 0);
            $active = !empty($_POST['is_active']) ? 1 : 0;
            $priceNight = trim((string) ($_POST['price_per_night'] ?? ''));

            if ($nameRo === '') {
                throw new RuntimeException('Numele (RO) este obligatoriu.');
            }
            if ($slug === '') {
                $slug = pcr_slugify_name($nameRo);
            }
            if ($slug === '' || strlen($slug) < 2) {
                throw new RuntimeException('Slug invalid. Folosește litere, cifre și cratimă (ex. casa-noua).');
            }
            if ($nameEn === '') {
                $nameEn = $nameRo;
            }
            if ($aboutRo === '') {
                $aboutRo = $nameRo;
            }
            if ($aboutEn === '') {
                $aboutEn = $nameEn;
            }
            if ($leadEn === '' && $leadRo !== '') {
                $leadEn = $leadRo;
            }
            if ($bodyEn === '' && $bodyRo !== '') {
                $bodyEn = $bodyRo;
            }
            if ($featuresEn === '' && $featuresRo !== '') {
                $featuresEn = $featuresRo;
            }

            $dup = $db->prepare('SELECT id FROM accommodations WHERE slug = ? AND id <> ? LIMIT 1');
            $dup->bind_param('si', $slug, $id);
            $dup->execute();
            if ($dup->get_result()->fetch_assoc()) {
                $dup->close();
                throw new RuntimeException('Slug-ul există deja. Alege altul.');
            }
            $dup->close();

            if ($id > 0) {
                $stmt = $db->prepare(
                    'UPDATE accommodations
                     SET slug=?, name_ro=?, name_en=?, lead_ro=?, lead_en=?, body_ro=?, body_en=?,
                         features_ro=?, features_en=?, about_title_ro=?, about_title_en=?,
                         sort_order=?, is_active=?
                     WHERE id=?'
                );
                $stmt->bind_param(
                    'sssssssssssiii',
                    $slug,
                    $nameRo,
                    $nameEn,
                    $leadRo,
                    $leadEn,
                    $bodyRo,
                    $bodyEn,
                    $featuresRo,
                    $featuresEn,
                    $aboutRo,
                    $aboutEn,
                    $sort,
                    $active,
                    $id
                );
                $stmt->execute();
                $stmt->close();
                pcr_flash('Cazare actualizată.');
            } else {
                $stmt = $db->prepare(
                    'INSERT INTO accommodations
                     (slug, name_ro, name_en, lead_ro, lead_en, body_ro, body_en,
                      features_ro, features_en, about_title_ro, about_title_en, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'sssssssssssii',
                    $slug,
                    $nameRo,
                    $nameEn,
                    $leadRo,
                    $leadEn,
                    $bodyRo,
                    $bodyEn,
                    $featuresRo,
                    $featuresEn,
                    $aboutRo,
                    $aboutEn,
                    $sort,
                    $active
                );
                $stmt->execute();
                $newId = (int) $stmt->insert_id;
                $stmt->close();

                $dir = pcr_cabin_media_dir($slug);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }

                if ($priceNight !== '' && is_numeric($priceNight) && (float) $priceNight >= 0 && $newId > 0) {
                    $price = (float) $priceNight;
                    $lro = 'Tarif pe noapte';
                    $len = 'Price per night';
                    $currency = 'RON';
                    $min = 1;
                    $pstmt = $db->prepare(
                        'INSERT INTO prices (accommodation_id, label_ro, label_en, price_per_night, currency, min_nights)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $pstmt->bind_param('issdsi', $newId, $lro, $len, $price, $currency, $min);
                    $pstmt->execute();
                    $pstmt->close();
                }

                pcr_flash(
                    'Cazare adăugată. Poți încărca fotografii la Fotografii și ajusta prețurile la Prețuri / Oferte.'
                );
            }
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Cazare invalidă.');
            }
            $stmt = $db->prepare('DELETE FROM accommodations WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Cazare ștearsă (prețuri și fotografii asociate au fost eliminate).');
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    pcr_redirect(pcr_admin_url('accommodations.php'));
}

$editId = (int) ($_GET['edit'] ?? 0);
$edit = null;
if ($editId > 0) {
    $stmt = $db->prepare('SELECT * FROM accommodations WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
}

$rows = $db->query(
    'SELECT a.*,
            (SELECT COUNT(*) FROM prices p WHERE p.accommodation_id = a.id) AS prices_count,
            (SELECT COUNT(*) FROM cabin_photos c WHERE c.accommodation_id = a.id AND c.is_active = 1) AS photos_count
     FROM accommodations a
     ORDER BY a.sort_order ASC, a.id ASC'
);

pcr_admin_header('Cazări', 'accommodations');
pcr_flash_render();
?>
<div class="panel">
  <h2><?= $edit ? 'Editează cazarea' : 'Adaugă o cazare nouă' ?></h2>
  <p class="hint">
    După salvare, apar pe site (dacă e activă). Adaugă fotografii din
    <a href="<?= pcr_h(pcr_admin_url('photos.php')) ?>">Fotografii</a>
    și tarife din
    <a href="<?= pcr_h(pcr_admin_url('prices.php')) ?>">Prețuri / Oferte</a>.
    Dotările: câte una pe linie.
  </p>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="save" />
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>" />
    <label>Nume (RO) *
      <input name="name_ro" required maxlength="160" value="<?= pcr_h((string) ($edit['name_ro'] ?? '')) ?>" />
    </label>
    <label>Nume (EN)
      <input name="name_en" maxlength="160" value="<?= pcr_h((string) ($edit['name_en'] ?? '')) ?>" placeholder="same as RO if empty" />
    </label>
    <label>Slug (URL) *
      <input name="slug" maxlength="64" pattern="[a-z0-9\-]*" value="<?= pcr_h((string) ($edit['slug'] ?? '')) ?>" placeholder="ex. casa-noua" />
    </label>
    <label>Ordine
      <input type="number" name="sort_order" value="<?= (int) ($edit['sort_order'] ?? 10) ?>" />
    </label>
    <label style="grid-column:1/-1">Lead / slogan (RO)
      <input name="lead_ro" maxlength="500" value="<?= pcr_h((string) ($edit['lead_ro'] ?? '')) ?>" />
    </label>
    <label style="grid-column:1/-1">Lead / slogan (EN)
      <input name="lead_en" maxlength="500" value="<?= pcr_h((string) ($edit['lead_en'] ?? '')) ?>" />
    </label>
    <label style="grid-column:1/-1">Descriere (RO)
      <textarea name="body_ro" rows="4"><?= pcr_h((string) ($edit['body_ro'] ?? '')) ?></textarea>
    </label>
    <label style="grid-column:1/-1">Descriere (EN)
      <textarea name="body_en" rows="4"><?= pcr_h((string) ($edit['body_en'] ?? '')) ?></textarea>
    </label>
    <label>Titlu secțiune despre (RO)
      <input name="about_title_ro" maxlength="160" value="<?= pcr_h((string) ($edit['about_title_ro'] ?? '')) ?>" />
    </label>
    <label>Titlu secțiune despre (EN)
      <input name="about_title_en" maxlength="160" value="<?= pcr_h((string) ($edit['about_title_en'] ?? '')) ?>" />
    </label>
    <label style="grid-column:1/-1">Dotări (RO) — câte una pe linie
      <textarea name="features_ro" rows="5" placeholder="Bucătărie utilată&#10;Terasă&#10;Parcare"><?= pcr_h((string) ($edit['features_ro'] ?? '')) ?></textarea>
    </label>
    <label style="grid-column:1/-1">Dotări (EN) — one per line
      <textarea name="features_en" rows="5"><?= pcr_h((string) ($edit['features_en'] ?? '')) ?></textarea>
    </label>
    <?php if (!$edit): ?>
      <label>Preț inițial / noapte (RON, opțional)
        <input type="number" name="price_per_night" min="0" step="1" placeholder="ex. 500" />
      </label>
    <?php endif; ?>
    <label class="check-row" style="align-self:end">
      <input type="checkbox" name="is_active" value="1" <?= !isset($edit['is_active']) || (int) $edit['is_active'] === 1 ? 'checked' : '' ?> />
      Activă pe site
    </label>
    <div class="actions" style="grid-column:1/-1">
      <button class="btn" type="submit"><?= $edit ? 'Salvează modificările' : 'Adaugă cazarea' ?></button>
      <?php if ($edit): ?>
        <a class="btn btn-ghost" href="<?= pcr_h(pcr_admin_url('accommodations.php')) ?>">Anulează</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="panel">
  <h2>Cazări existente</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Ordine</th>
          <th>Nume</th>
          <th>Slug</th>
          <th>Prețuri</th>
          <th>Foto</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $rows->fetch_assoc()): ?>
          <tr>
            <td><?= (int) $row['sort_order'] ?></td>
            <td>
              <strong><?= pcr_h((string) $row['name_ro']) ?></strong>
              <?php if ((string) $row['name_en'] !== (string) $row['name_ro']): ?>
                <br><span class="muted"><?= pcr_h((string) $row['name_en']) ?></span>
              <?php endif; ?>
            </td>
            <td><code><?= pcr_h((string) $row['slug']) ?></code></td>
            <td><?= (int) $row['prices_count'] ?></td>
            <td><?= (int) $row['photos_count'] ?></td>
            <td>
              <?php if ((int) $row['is_active'] === 1): ?>
                <span class="badge badge-confirmed">Activă</span>
              <?php else: ?>
                <span class="badge badge-rejected">Inactivă</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="actions">
                <a class="btn btn-ghost btn-sm" href="<?= pcr_h(pcr_admin_url('accommodations.php?edit=' . (int) $row['id'])) ?>">Editează</a>
                <a class="btn btn-ghost btn-sm" href="<?= pcr_h(pcr_admin_url('photos.php?acc=' . (int) $row['id'])) ?>">Foto</a>
                <a class="btn btn-ghost btn-sm" href="<?= pcr_h(pcr_admin_url('prices.php')) ?>">Prețuri</a>
                <form method="post" onsubmit="return confirm('Ștergi această cazare? Prețurile și fotografiile asociate dispar.');" style="display:inline">
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $row['id'] ?>" />
                  <button class="btn btn-danger btn-sm" type="submit">Șterge</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php pcr_admin_footer(); ?>
