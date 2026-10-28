<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/settings.php';
require_once dirname(__DIR__) . '/includes/schema.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$db = pcr_db();
pcr_ensure_site_settings($db);

function pcr_settings_safe_photo_name(string $name): string
{
    $name = strtolower(basename($name));
    $name = preg_replace('/[^a-z0-9._-]/', '-', $name) ?: 'photo.jpg';
    if (!preg_match('/\.(jpe?g|png|webp)$/', $name)) {
        $name .= '.jpg';
    }
    return $name;
}

function pcr_settings_resize_upload(string $tmp, string $dest): void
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
    $max = 1920;
    $scale = min(1, $max / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagejpeg($dst, $dest, 86);
    imagedestroy($src);
    imagedestroy($dst);
}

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
        } elseif ($action === 'save_homepage_hero') {
            $path = trim((string) ($_POST['homepage_hero_image'] ?? ''));
            if ($path === '') {
                pcr_setting_set('homepage_hero_image', '');
                pcr_flash('Imaginea principală a fost ștearsă — pe homepage rămâne caruselul sezonier.');
            } elseif (!pcr_is_safe_media_rel($path)) {
                throw new RuntimeException('Imaginea selectată nu este validă sau lipsește de pe disc.');
            } else {
                pcr_setting_set('homepage_hero_image', $path);
                pcr_flash('Imaginea principală de pe homepage a fost salvată.');
            }
        } elseif ($action === 'upload_homepage_hero') {
            if (empty($_FILES['photo']['tmp_name']) || !is_uploaded_file($_FILES['photo']['tmp_name'])) {
                throw new RuntimeException('Selectează o fotografie.');
            }
            $dir = pcr_media_root() . '/homepage';
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new RuntimeException('Nu pot crea folderul media/homepage.');
            }
            $orig = (string) ($_FILES['photo']['name'] ?? 'photo.jpg');
            $base = pathinfo(pcr_settings_safe_photo_name($orig), PATHINFO_FILENAME);
            $filename = $base . '-' . date('Ymd-His') . '.jpg';
            $dest = $dir . '/' . $filename;
            pcr_settings_resize_upload($_FILES['photo']['tmp_name'], $dest);
            $rel = 'homepage/' . $filename;
            pcr_setting_set('homepage_hero_image', $rel);
            pcr_flash('Fotografia a fost încărcată și setată ca imagine principală pe homepage.');
        } elseif ($action === 'clear_homepage_hero') {
            pcr_setting_set('homepage_hero_image', '');
            pcr_flash('Imaginea principală a fost ștearsă — pe homepage rămâne caruselul sezonier.');
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    pcr_redirect(pcr_admin_url('settings.php'));
}

$enabled = pcr_under_construction_enabled();
$message = pcr_setting_get('under_construction_message', '');
$heroRel = pcr_homepage_hero_image();
$heroUrl = $heroRel !== '' ? pcr_url('media/' . $heroRel) : '';
$mediaChoices = pcr_list_media_images_for_picker(200);

pcr_admin_header('Setări site', 'settings');
pcr_flash_render();
?>
<div class="panel">
  <h2>Imagine principală (homepage)</h2>
  <p class="hint">
    Alege fotografia afișată <strong>prima</strong> în hero-ul de pe pagina principală.
    Dacă nu setezi nimic, rămâne caruselul sezonier automat.
    Schimbarea apare imediat pe site (fără redeploy).
  </p>

  <?php if ($heroRel !== ''): ?>
    <div class="hero-current">
      <img src="<?= pcr_h($heroUrl) ?>" alt="Imagine principală curentă" />
      <div>
        <p><strong>Activă acum</strong></p>
        <p class="hint" style="margin:0"><code><?= pcr_h($heroRel) ?></code></p>
        <form method="post" style="margin-top:0.75rem">
          <input type="hidden" name="action" value="clear_homepage_hero" />
          <button class="btn btn-ghost" type="submit"
            onclick="return confirm('Revii la caruselul sezonier fără imagine fixă?')">
            Șterge selecția
          </button>
        </form>
      </div>
    </div>
  <?php else: ?>
    <p class="hint">Nicio imagine fixă — se folosește caruselul sezonier.</p>
  <?php endif; ?>

  <h3 style="margin-top:1.25rem">Încarcă o fotografie nouă</h3>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <input type="hidden" name="action" value="upload_homepage_hero" />
    <label>Fișier
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required />
    </label>
    <div class="actions" style="align-self:end">
      <button class="btn" type="submit">Încarcă și setează</button>
    </div>
  </form>
  <p class="hint">Se salvează în <code>media/homepage/</code> și devine automat imaginea principală.</p>

  <h3 style="margin-top:1.25rem">Alege din fotografiile existente</h3>
  <form method="post">
    <input type="hidden" name="action" value="save_homepage_hero" />
    <div class="hero-picker">
      <?php
      $lastGroup = null;
      foreach ($mediaChoices as $img):
          if ($lastGroup !== $img['group']):
              $lastGroup = $img['group'];
              ?>
              <p class="hero-picker-group"><?= pcr_h((string) $lastGroup) ?></p>
          <?php endif; ?>
        <label class="hero-pick<?= $heroRel === $img['path'] ? ' is-selected' : '' ?>">
          <input type="radio" name="homepage_hero_image" value="<?= pcr_h($img['path']) ?>"
            <?= $heroRel === $img['path'] ? 'checked' : '' ?> />
          <img src="<?= pcr_h($img['url']) ?>" alt="" loading="lazy" />
          <span><?= pcr_h(basename($img['path'])) ?></span>
        </label>
      <?php endforeach; ?>
      <?php if (!$mediaChoices): ?>
        <p class="hint">Nu am găsit imagini în <code>media/</code>.</p>
      <?php endif; ?>
    </div>
    <div class="actions" style="margin-top:1rem">
      <button class="btn" type="submit">Salvează imaginea selectată</button>
      <button class="btn btn-ghost" type="submit" name="homepage_hero_image" value="">
        Fără imagine fixă
      </button>
    </div>
  </form>
</div>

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

<style>
.hint { color: var(--muted); font-size: 0.88rem; }
.check-row { display: flex !important; flex-direction: row; align-items: center; gap: 0.5rem; }
.check-row input { width: auto; }
.hero-current {
  display: grid;
  grid-template-columns: minmax(10rem, 16rem) 1fr;
  gap: 1rem;
  align-items: center;
  margin: 1rem 0;
}
.hero-current img {
  width: 100%;
  height: 9rem;
  object-fit: cover;
  border-radius: 0.85rem;
  border: 1px solid var(--line);
  background: #eee;
}
.hero-picker {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(9.5rem, 1fr));
  gap: 0.75rem;
  max-height: 28rem;
  overflow: auto;
  padding: 0.25rem;
  border: 1px solid var(--line);
  border-radius: 0.85rem;
  background: #fafafa;
}
.hero-picker-group {
  grid-column: 1 / -1;
  margin: 0.35rem 0 0;
  font-size: 0.78rem;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--muted);
  font-weight: 700;
}
.hero-pick {
  display: grid !important;
  gap: 0.35rem;
  margin: 0;
  padding: 0.35rem;
  border: 2px solid transparent;
  border-radius: 0.75rem;
  background: #fff;
  cursor: pointer;
  position: relative;
}
.hero-pick.is-selected,
.hero-pick:has(input:checked) {
  border-color: var(--forest, #1a3326);
  box-shadow: 0 0 0 1px rgba(26, 51, 38, 0.15);
}
.hero-pick input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}
.hero-pick img {
  width: 100%;
  height: 5.5rem;
  object-fit: cover;
  border-radius: 0.55rem;
  background: #e8e8e8;
  display: block;
}
.hero-pick span {
  font-size: 0.68rem;
  color: var(--muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
@media (max-width: 640px) {
  .hero-current { grid-template-columns: 1fr; }
}
</style>
<?php pcr_admin_footer(); ?>
