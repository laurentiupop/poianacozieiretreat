<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$db = pcr_db();
$categories = [
    'exterior' => 'Exterior',
    'terrace' => 'Terasă & grădină',
    'interior' => 'Interior',
    'kitchen' => 'Bucătărie',
    'bathroom' => 'Baie',
    'bedroom' => 'Dormitor',
    'views' => 'Priveliști',
    'extra' => 'Altele',
];

$accRows = $db->query('SELECT id, slug, name_ro, is_active FROM accommodations ORDER BY sort_order, id');
$accommodations = [];
while ($row = $accRows->fetch_assoc()) {
    $accommodations[] = $row;
}

$accId = (int) ($_GET['acc'] ?? ($accommodations[0]['id'] ?? 0));
$current = null;
foreach ($accommodations as $a) {
    if ((int) $a['id'] === $accId) {
        $current = $a;
        break;
    }
}
if (!$current && $accommodations) {
    $current = $accommodations[0];
    $accId = (int) $current['id'];
}

function pcr_safe_photo_name(string $name): string
{
    $name = strtolower(basename($name));
    $name = preg_replace('/[^a-z0-9._-]/', '-', $name) ?: 'photo.jpg';
    if (!preg_match('/\.(jpe?g|png|webp)$/', $name)) {
        $name .= '.jpg';
    }
    return $name;
}

function pcr_resize_upload(string $tmp, string $dest): void
{
    $info = @getimagesize($tmp);
    if (!$info) {
        throw new RuntimeException('Fișierul nu este o imagine validă.');
    }
    $mime = $info['mime'] ?? '';
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmp),
        'image/png' => @imagecreatefrompng($tmp),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        default => false,
    };
    if (!$src) {
        throw new RuntimeException('Nu pot citi imaginea (JPEG/PNG/WebP).');
    }

    $w = imagesx($src);
    $h = imagesy($src);
    $max = 1600;
    $scale = min(1, $max / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagejpeg($dst, $dest, 85);
    imagedestroy($src);
    imagedestroy($dst);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $current) {
    $action = $_POST['action'] ?? '';
    try {
        $slug = (string) $current['slug'];
        $dir = pcr_cabin_media_dir($slug);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Nu pot crea folderul media.');
        }

        if ($action === 'upload') {
            $category = (string) ($_POST['category'] ?? 'extra');
            if (!isset($categories[$category])) {
                $category = 'extra';
            }
            $altRo = trim((string) ($_POST['alt_ro'] ?? ''));
            $altEn = trim((string) ($_POST['alt_en'] ?? ''));
            if (empty($_FILES['photo']['tmp_name']) || !is_uploaded_file($_FILES['photo']['tmp_name'])) {
                throw new RuntimeException('Selectează o fotografie.');
            }
            $orig = (string) ($_FILES['photo']['name'] ?? 'photo.jpg');
            $base = pathinfo(pcr_safe_photo_name($orig), PATHINFO_FILENAME);
            $filename = $base . '.jpg';
            $dest = $dir . '/' . $filename;
            $n = 1;
            while (is_file($dest)) {
                $filename = $base . '-' . $n . '.jpg';
                $dest = $dir . '/' . $filename;
                $n++;
            }
            pcr_resize_upload($_FILES['photo']['tmp_name'], $dest);

            $sort = 0;
            $max = $db->prepare('SELECT COALESCE(MAX(sort_order), 0) AS m FROM cabin_photos WHERE accommodation_id = ?');
            $max->bind_param('i', $accId);
            $max->execute();
            $sort = (int) ($max->get_result()->fetch_assoc()['m'] ?? 0) + 10;
            $max->close();

            $stmt = $db->prepare(
                'INSERT INTO cabin_photos (accommodation_id, filename, category, alt_ro, alt_en, sort_order, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE category=VALUES(category), alt_ro=VALUES(alt_ro), alt_en=VALUES(alt_en), is_active=1'
            );
            $stmt->bind_param('issssi', $accId, $filename, $category, $altRo, $altEn, $sort);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Fotografie adăugată.');
        }

        if ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $category = (string) ($_POST['category'] ?? 'extra');
            if (!isset($categories[$category])) {
                $category = 'extra';
            }
            $altRo = trim((string) ($_POST['alt_ro'] ?? ''));
            $altEn = trim((string) ($_POST['alt_en'] ?? ''));
            $sort = (int) ($_POST['sort_order'] ?? 0);
            $active = !empty($_POST['is_active']) ? 1 : 0;
            $stmt = $db->prepare(
                'UPDATE cabin_photos SET category=?, alt_ro=?, alt_en=?, sort_order=?, is_active=? WHERE id=? AND accommodation_id=?'
            );
            $stmt->bind_param('sssiiii', $category, $altRo, $altEn, $sort, $active, $id, $accId);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Fotografie actualizată.');
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $db->prepare('SELECT filename FROM cabin_photos WHERE id=? AND accommodation_id=?');
            $stmt->bind_param('ii', $id, $accId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row) {
                $path = $dir . '/' . $row['filename'];
                if (is_file($path)) {
                    @unlink($path);
                }
                $del = $db->prepare('DELETE FROM cabin_photos WHERE id=? AND accommodation_id=?');
                $del->bind_param('ii', $id, $accId);
                $del->execute();
                $del->close();
            }
            pcr_flash('Fotografie ștearsă.');
        }

        if ($action === 'sync') {
            $dir = pcr_cabin_media_dir((string) $current['slug']);
            $added = 0;
            $guessCategory = static function (string $file): string {
                $base = strtolower(pathinfo($file, PATHINFO_FILENAME));
                if (str_starts_with($base, 'exterior') || str_starts_with($base, 'facade')) {
                    return 'exterior';
                }
                if (
                    str_starts_with($base, 'terrace')
                    || str_starts_with($base, 'garden')
                    || str_starts_with($base, 'lounge')
                ) {
                    return 'terrace';
                }
                if (
                    str_starts_with($base, 'living')
                    || str_starts_with($base, 'interior')
                ) {
                    return 'interior';
                }
                if (str_starts_with($base, 'kitchen')) {
                    return 'kitchen';
                }
                if (str_starts_with($base, 'bathroom') || str_starts_with($base, 'bath')) {
                    return 'bathroom';
                }
                if (str_starts_with($base, 'bedroom') || str_starts_with($base, 'bed')) {
                    return 'bedroom';
                }
                if (str_starts_with($base, 'view')) {
                    return 'views';
                }
                return 'extra';
            };
            if (is_dir($dir)) {
                $sort = 0;
                foreach (scandir($dir) ?: [] as $file) {
                    if (!preg_match('/\.(jpe?g|png|webp)$/i', $file)) {
                        continue;
                    }
                    $category = $guessCategory($file);
                    $alt = pathinfo($file, PATHINFO_FILENAME);
                    $sort += 10;
                    $stmt = $db->prepare(
                        'INSERT INTO cabin_photos (accommodation_id, filename, category, alt_ro, alt_en, sort_order, is_active)
                         VALUES (?, ?, ?, ?, ?, ?, 1)
                         ON DUPLICATE KEY UPDATE
                           category = IF(category = \'extra\', VALUES(category), category),
                           is_active = 1'
                    );
                    $stmt->bind_param('issssi', $accId, $file, $category, $alt, $alt, $sort);
                    $stmt->execute();
                    if ($stmt->affected_rows > 0) {
                        $added++;
                    }
                    $stmt->close();
                }
            }
            pcr_flash("Sincronizare: {$added} fișiere actualizate din folder (categorii după nume).");
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    pcr_redirect(pcr_admin_url('photos.php?acc=' . $accId));
}

$photos = [];
if ($current) {
    $stmt = $db->prepare(
        'SELECT * FROM cabin_photos WHERE accommodation_id = ? ORDER BY sort_order ASC, id ASC'
    );
    $stmt->bind_param('i', $accId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $photos[] = $row;
    }
    $stmt->close();
}

$mediaBase = pcr_url('media/' . ($current['slug'] ?? '') . '/');

pcr_admin_header('Fotografii cabane', 'photos');
pcr_flash_render();
?>
<div class="panel">
  <form method="get" class="form-grid">
    <label>Cazare
      <select name="acc" onchange="this.form.submit()">
        <?php foreach ($accommodations as $a): ?>
          <option value="<?= (int) $a['id'] ?>" <?= (int) $a['id'] === $accId ? 'selected' : '' ?>>
            <?= pcr_h($a['name_ro']) ?><?= isset($a['is_active']) && (int) $a['is_active'] !== 1 ? ' (inactivă)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
  </form>
</div>

<?php if ($current): ?>
<div class="panel">
  <h2>Adaugă fotografie — <?= pcr_h($current['name_ro']) ?></h2>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <input type="hidden" name="action" value="upload" />
    <label>Fișier
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required />
    </label>
    <label>Categorie
      <select name="category">
        <?php foreach ($categories as $key => $label): ?>
          <option value="<?= pcr_h($key) ?>"><?= pcr_h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Alt text RO
      <input name="alt_ro" placeholder="Descriere scurtă" />
    </label>
    <label>Alt text EN
      <input name="alt_en" placeholder="Short description" />
    </label>
    <div class="actions" style="grid-column:1/-1">
      <button class="btn" type="submit">Încarcă</button>
      <button class="btn btn-ghost" type="submit" name="action" value="sync" formnovalidate
        onclick="return confirm('Importă fișierele existente din folderul media care nu sunt încă în listă?')">
        Sincronizează din folder
      </button>
    </div>
  </form>
  <p class="hint">Folder: <code>media/<?= pcr_h($current['slug']) ?>/</code> — imaginile noi apar pe site după salvare (galerie dinamică).</p>
</div>

<div class="panel">
  <h2>Galerie (<?= count($photos) ?>)</h2>
  <?php if (!$photos): ?>
    <p class="hint">Nicio fotografie în baza de date. Folosește „Sincronizează din folder” pentru pozele deja pe disc, sau încarcă altele noi.</p>
  <?php endif; ?>
  <div class="photo-admin-grid">
    <?php foreach ($photos as $p): ?>
      <article class="photo-admin-card<?= empty($p['is_active']) ? ' is-off' : '' ?>">
        <img src="<?= pcr_h($mediaBase . $p['filename']) ?>" alt="" loading="lazy" />
        <form method="post" class="form-grid photo-admin-form">
          <input type="hidden" name="action" value="update" />
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>" />
          <label>Fișier
            <input value="<?= pcr_h($p['filename']) ?>" disabled />
          </label>
          <label>Categorie
            <select name="category">
              <?php foreach ($categories as $key => $label): ?>
                <option value="<?= pcr_h($key) ?>" <?= $p['category'] === $key ? 'selected' : '' ?>><?= pcr_h($label) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Alt RO
            <input name="alt_ro" value="<?= pcr_h($p['alt_ro']) ?>" />
          </label>
          <label>Alt EN
            <input name="alt_en" value="<?= pcr_h($p['alt_en']) ?>" />
          </label>
          <label>Ordine
            <input type="number" name="sort_order" value="<?= (int) $p['sort_order'] ?>" />
          </label>
          <label class="check-row">
            <input type="checkbox" name="is_active" value="1" <?= !empty($p['is_active']) ? 'checked' : '' ?> />
            <span>Activă pe site</span>
          </label>
          <div class="actions">
            <button class="btn" type="submit">Salvează</button>
            <button class="btn btn-danger" type="submit" name="action" value="delete"
              onclick="return confirm('Ștergi fotografia de pe disc și din listă?')">Șterge</button>
          </div>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<style>
.photo-admin-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); }
.photo-admin-card { border: 1px solid var(--line); border-radius: 1rem; overflow: hidden; background: #fff; }
.photo-admin-card.is-off { opacity: 0.55; }
.photo-admin-card img { width: 100%; height: 160px; object-fit: cover; display: block; background: #eee; }
.photo-admin-form { padding: 0.85rem; }
.hint { color: var(--muted); font-size: 0.88rem; }
.check-row { display: flex !important; flex-direction: row; align-items: center; gap: 0.5rem; }
.check-row input { width: auto; }
.price-was { text-decoration: line-through; color: var(--muted); margin-left: 0.35rem; font-size: 0.85em; }
</style>
<?php pcr_admin_footer(); ?>
