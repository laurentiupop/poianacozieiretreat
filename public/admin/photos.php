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
    $action = (string) ($_POST['action'] ?? '');
    $jsonBody = null;
    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    if ($action === '' && str_contains($contentType, 'application/json')) {
        $jsonBody = json_decode(file_get_contents('php://input') ?: '', true);
        if (is_array($jsonBody)) {
            $action = (string) ($jsonBody['action'] ?? '');
            if (!empty($jsonBody['acc'])) {
                $postedAcc = (int) $jsonBody['acc'];
                foreach ($accommodations as $a) {
                    if ((int) $a['id'] === $postedAcc) {
                        $current = $a;
                        $accId = $postedAcc;
                        break;
                    }
                }
            }
        }
    }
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

        if ($action === 'set_cover') {
            $id = (int) ($_POST['id'] ?? 0);
            $check = $db->prepare('SELECT id FROM cabin_photos WHERE id = ? AND accommodation_id = ? LIMIT 1');
            $check->bind_param('ii', $id, $accId);
            $check->execute();
            $exists = (bool) $check->get_result()->fetch_assoc();
            $check->close();
            if (!$exists) {
                throw new RuntimeException('Fotografia nu a fost găsită.');
            }

            $ids = [];
            $list = $db->prepare(
                'SELECT id FROM cabin_photos WHERE accommodation_id = ? ORDER BY sort_order ASC, id ASC'
            );
            $list->bind_param('i', $accId);
            $list->execute();
            $res = $list->get_result();
            while ($row = $res->fetch_assoc()) {
                $pid = (int) $row['id'];
                if ($pid !== $id) {
                    $ids[] = $pid;
                }
            }
            $list->close();
            array_unshift($ids, $id);

            $upd = $db->prepare(
                'UPDATE cabin_photos SET sort_order = ?, is_active = IF(id = ?, 1, is_active)
                 WHERE id = ? AND accommodation_id = ?'
            );
            $sort = 10;
            foreach ($ids as $pid) {
                $upd->bind_param('iiii', $sort, $id, $pid, $accId);
                $upd->execute();
                $sort += 10;
            }
            $upd->close();
            pcr_flash('Imaginea principală a cazării a fost actualizată.');
        }

        if ($action === 'reorder') {
            $wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
                || str_contains($contentType, 'application/json');
            $ids = $_POST['order'] ?? null;
            if (!is_array($ids) && is_array($jsonBody)) {
                $ids = $jsonBody['order'] ?? [];
            }
            if (!is_array($ids)) {
                $ids = [];
            }
            $ids = array_values(array_unique(array_map('intval', $ids)));
            $ids = array_values(array_filter($ids, static fn(int $id): bool => $id > 0));
            if (!$ids) {
                throw new RuntimeException('Ordinea este goală.');
            }
            $upd = $db->prepare(
                'UPDATE cabin_photos SET sort_order = ? WHERE id = ? AND accommodation_id = ?'
            );
            $sort = 10;
            $updated = 0;
            foreach ($ids as $id) {
                $upd->bind_param('iii', $sort, $id, $accId);
                $upd->execute();
                $updated++;
                $sort += 10;
            }
            $upd->close();
            if ($wantsJson) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['ok' => true, 'updated' => $updated], JSON_UNESCAPED_UNICODE);
                exit;
            }
            pcr_flash('Ordinea fotografiilor a fost salvată.');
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
        $wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || str_contains($contentType, 'application/json');
        if ($wantsJson) {
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }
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
$coverId = null;
foreach ($photos as $p) {
    if (!empty($p['is_active'])) {
        $coverId = (int) $p['id'];
        break;
    }
}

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
  <?php else: ?>
    <p class="hint">
      Trage fotografiile (din zona cu imaginea) ca să le reordonezi — ordinea se salvează automat.
      Imagine principală = prima activă: apare pe cardul cazării pe homepage și ca cover în galerie.
      Poți apăsa și „Setează ca principală”.
      <span id="photo-order-status" class="photo-order-status" aria-live="polite"></span>
    </p>
  <?php endif; ?>
  <div class="photo-admin-grid" id="photo-sort-grid" data-acc="<?= (int) $accId ?>">
    <?php foreach ($photos as $index => $p): ?>
      <?php $isCover = $coverId !== null && (int) $p['id'] === $coverId; ?>
      <article
        class="photo-admin-card<?= empty($p['is_active']) ? ' is-off' : '' ?><?= $isCover ? ' is-cover' : '' ?>"
        data-id="<?= (int) $p['id'] ?>"
        draggable="false"
      >
        <div class="photo-drag-handle" title="Trage pentru a reordona">
          <span class="photo-pos" aria-hidden="true"><?= $index + 1 ?></span>
          <?php if ($isCover): ?>
            <span class="photo-cover-badge">Principală</span>
          <?php endif; ?>
          <img src="<?= pcr_h($mediaBase . $p['filename']) ?>" alt="" loading="lazy" draggable="false" />
          <span class="photo-drag-hint">⋮⋮ Trage</span>
        </div>
        <form method="post" class="form-grid photo-admin-form">
          <input type="hidden" name="action" value="update" />
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>" />
          <input type="hidden" name="sort_order" value="<?= (int) $p['sort_order'] ?>" class="photo-sort-input" />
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
          <label class="check-row">
            <input type="checkbox" name="is_active" value="1" <?= !empty($p['is_active']) ? 'checked' : '' ?> />
            <span>Activă pe site</span>
          </label>
          <div class="actions">
            <?php if (!$isCover): ?>
              <button class="btn btn-ghost" type="submit" name="action" value="set_cover">
                Setează ca principală
              </button>
            <?php endif; ?>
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
.photo-admin-card {
  border: 1px solid var(--line);
  border-radius: 1rem;
  overflow: hidden;
  background: #fff;
  transition: box-shadow 0.15s ease, opacity 0.15s ease, transform 0.15s ease;
}
.photo-admin-card.is-off { opacity: 0.55; }
.photo-admin-card.is-cover { border-color: var(--forest, #1a3326); box-shadow: 0 0 0 1px rgba(26, 51, 38, 0.2); }
.photo-admin-card.is-dragging {
  opacity: 0.45;
  box-shadow: 0 12px 28px rgba(26, 51, 38, 0.18);
  transform: scale(1.02);
}
.photo-cover-badge {
  position: absolute;
  top: 0.55rem;
  right: 0.55rem;
  z-index: 1;
  padding: 0.22rem 0.55rem;
  border-radius: 999px;
  background: rgba(196, 165, 116, 0.95);
  color: #1a3326;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.02em;
}
.photo-admin-card.is-drop-target {
  outline: 2px solid var(--forest, #1a3326);
  outline-offset: 2px;
}
.photo-drag-handle {
  position: relative;
  cursor: grab;
  user-select: none;
  touch-action: none;
}
.photo-drag-handle:active { cursor: grabbing; }
.photo-drag-handle img { width: 100%; height: 160px; object-fit: cover; display: block; background: #eee; pointer-events: none; }
.photo-pos {
  position: absolute;
  top: 0.55rem;
  left: 0.55rem;
  z-index: 1;
  min-width: 1.6rem;
  height: 1.6rem;
  padding: 0 0.4rem;
  border-radius: 999px;
  background: rgba(26, 51, 38, 0.88);
  color: #fff;
  font-size: 0.78rem;
  font-weight: 700;
  display: inline-grid;
  place-items: center;
}
.photo-drag-hint {
  position: absolute;
  right: 0.55rem;
  bottom: 0.55rem;
  z-index: 1;
  padding: 0.2rem 0.5rem;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.9);
  color: var(--muted, #5f6d64);
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.02em;
}
.photo-admin-form { padding: 0.85rem; }
.photo-order-status { margin-left: 0.35rem; font-weight: 600; }
.photo-order-status.is-ok { color: #1a7a3c; }
.photo-order-status.is-err { color: #a12828; }
.photo-order-status.is-busy { color: var(--muted); }
.hint { color: var(--muted); font-size: 0.88rem; }
.check-row { display: flex !important; flex-direction: row; align-items: center; gap: 0.5rem; }
.check-row input { width: auto; }
.price-was { text-decoration: line-through; color: var(--muted); margin-left: 0.35rem; font-size: 0.85em; }
</style>
<script>
(function () {
  const grid = document.getElementById('photo-sort-grid')
  if (!grid) return

  const statusEl = document.getElementById('photo-order-status')
  const accId = Number(grid.dataset.acc || 0)
  let dragCard = null
  let saveTimer = null
  let orderBefore = ''

  function cards() {
    return Array.from(grid.querySelectorAll('.photo-admin-card'))
  }

  function orderKey() {
    return cards().map((card) => card.dataset.id).join(',')
  }

  function refreshPositions() {
    let coverAssigned = false
    cards().forEach((card, i) => {
      const badge = card.querySelector('.photo-pos')
      if (badge) badge.textContent = String(i + 1)
      const sortInput = card.querySelector('.photo-sort-input')
      if (sortInput) sortInput.value = String((i + 1) * 10)

      const active = card.querySelector('input[name="is_active"]')
      const isActive = !active || active.checked
      const isCover = !coverAssigned && isActive
      if (isCover) coverAssigned = true
      card.classList.toggle('is-cover', isCover)
      let coverBadge = card.querySelector('.photo-cover-badge')
      if (isCover && !coverBadge) {
        coverBadge = document.createElement('span')
        coverBadge.className = 'photo-cover-badge'
        coverBadge.textContent = 'Principală'
        card.querySelector('.photo-drag-handle')?.appendChild(coverBadge)
      } else if (!isCover && coverBadge) {
        coverBadge.remove()
      }
      const setBtn = card.querySelector('button[name="action"][value="set_cover"]')
      if (setBtn) setBtn.hidden = isCover
    })
  }

  function setStatus(text, kind) {
    if (!statusEl) return
    statusEl.textContent = text || ''
    statusEl.className = 'photo-order-status' + (kind ? ' is-' + kind : '')
  }

  function saveOrder() {
    const order = cards().map((card) => Number(card.dataset.id)).filter((id) => id > 0)
    if (!order.length || !accId) return
    setStatus('Se salvează ordinea…', 'busy')
    const url = window.location.pathname + window.location.search
    fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({ action: 'reorder', acc: accId, order }),
      credentials: 'same-origin',
    })
      .then((r) => r.json().then((data) => ({ ok: r.ok, data })).catch(() => ({ ok: false, data: null })))
      .then(({ ok, data }) => {
        if (!ok || !data?.ok) throw new Error(data?.error || 'save failed')
        orderBefore = orderKey()
        setStatus('Ordine salvată.', 'ok')
        window.setTimeout(() => setStatus('', ''), 2200)
      })
      .catch(() => {
        setStatus('Nu am putut salva ordinea. Reîncearcă.', 'err')
      })
  }

  function scheduleSave() {
    window.clearTimeout(saveTimer)
    saveTimer = window.setTimeout(saveOrder, 250)
  }

  function clearDragState() {
    cards().forEach((card) => {
      card.classList.remove('is-dragging', 'is-drop-target')
      card.setAttribute('draggable', 'false')
    })
    dragCard = null
  }

  // Enable drag only from the image handle (forms stay editable).
  // dragstart's event.target is often the card itself, so we arm on pointerdown.
  grid.addEventListener('pointerdown', (event) => {
    if (event.button != null && event.button !== 0) return
    const handle = event.target.closest('.photo-drag-handle')
    if (!handle || !grid.contains(handle)) return
    const card = handle.closest('.photo-admin-card')
    if (!card) return
    card.setAttribute('draggable', 'true')
  })

  // If the user clicks the handle without dragging, disarm. Do not disarm while a
  // drag is active — some browsers fire pointerup as the drag starts.
  window.addEventListener('pointerup', () => {
    if (dragCard) return
    cards().forEach((card) => card.setAttribute('draggable', 'false'))
  })
  window.addEventListener('pointercancel', () => {
    if (dragCard) return
    cards().forEach((card) => card.setAttribute('draggable', 'false'))
  })

  grid.addEventListener('dragstart', (event) => {
    const card = event.target.closest('.photo-admin-card')
    if (!card || !grid.contains(card) || card.getAttribute('draggable') !== 'true') {
      event.preventDefault()
      return
    }
    dragCard = card
    orderBefore = orderKey()
    card.classList.add('is-dragging')
    try {
      event.dataTransfer.effectAllowed = 'move'
      event.dataTransfer.setData('text/plain', card.dataset.id || '')
    } catch (_) {}
  })

  grid.addEventListener('dragend', () => {
    const changed = orderBefore && orderBefore !== orderKey()
    clearDragState()
    refreshPositions()
    if (changed) scheduleSave()
  })

  grid.addEventListener('dragover', (event) => {
    if (!dragCard) return
    event.preventDefault()
    try {
      event.dataTransfer.dropEffect = 'move'
    } catch (_) {}
    const over = event.target.closest('.photo-admin-card')
    if (!over || over === dragCard || !grid.contains(over)) return
    cards().forEach((card) => card.classList.toggle('is-drop-target', card === over))
    const rect = over.getBoundingClientRect()
    const midX = rect.left + rect.width / 2
    const midY = rect.top + rect.height / 2
    const before = event.clientX < midX || (Math.abs(event.clientX - midX) < 8 && event.clientY < midY)
    if (before) grid.insertBefore(dragCard, over)
    else grid.insertBefore(dragCard, over.nextSibling)
    refreshPositions()
  })

  grid.addEventListener('drop', (event) => {
    event.preventDefault()
    cards().forEach((card) => card.classList.remove('is-drop-target'))
    refreshPositions()
    if (orderBefore && orderBefore !== orderKey()) scheduleSave()
  })

  grid.querySelectorAll('.photo-drag-handle img').forEach((img) => {
    img.setAttribute('draggable', 'false')
  })
})()
</script>
<?php pcr_admin_footer(); ?>
