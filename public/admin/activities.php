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

$units = [
    'per_booking' => 'Pe rezervare',
    'per_person' => 'Pe persoană',
    'per_night' => 'Pe noapte',
    'per_hour' => 'Pe oră',
    'on_request' => 'La cerere (fără preț pe site)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) ($_POST['slug'] ?? '')))) ?: '';
            $nameRo = trim((string) ($_POST['name_ro'] ?? ''));
            $nameEn = trim((string) ($_POST['name_en'] ?? ''));
            $descRo = trim((string) ($_POST['description_ro'] ?? ''));
            $descEn = trim((string) ($_POST['description_en'] ?? ''));
            $price = (float) ($_POST['price'] ?? 0);
            $currency = strtoupper(trim((string) ($_POST['currency'] ?? 'RON'))) ?: 'RON';
            $unit = (string) ($_POST['unit'] ?? 'per_booking');
            if (!isset($units[$unit])) {
                $unit = 'per_booking';
            }
            $sort = (int) ($_POST['sort_order'] ?? 0);
            $active = !empty($_POST['is_active']) ? 1 : 0;

            if ($slug === '' || $nameRo === '' || $price < 0) {
                throw new RuntimeException('Completează slug, nume RO și preț (≥ 0).');
            }
            if ($nameEn === '') {
                $nameEn = $nameRo;
            }

            if ($id > 0) {
                $stmt = $db->prepare(
                    'UPDATE activities SET slug=?, name_ro=?, name_en=?, description_ro=?, description_en=?, price=?, currency=?, unit=?, sort_order=?, is_active=? WHERE id=?'
                );
                $stmt->bind_param(
                    'sssssdssiii',
                    $slug,
                    $nameRo,
                    $nameEn,
                    $descRo,
                    $descEn,
                    $price,
                    $currency,
                    $unit,
                    $sort,
                    $active,
                    $id
                );
            } else {
                $stmt = $db->prepare(
                    'INSERT INTO activities (slug, name_ro, name_en, description_ro, description_en, price, currency, unit, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'sssssdssii',
                    $slug,
                    $nameRo,
                    $nameEn,
                    $descRo,
                    $descEn,
                    $price,
                    $currency,
                    $unit,
                    $sort,
                    $active
                );
            }
            $stmt->execute();
            $stmt->close();
            pcr_flash($id > 0 ? 'Activitate actualizată.' : 'Activitate adăugată.');
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $db->prepare('DELETE FROM activities WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();
                pcr_flash('Activitate ștearsă.');
            }
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    pcr_redirect(pcr_admin_url('activities.php'));
}

$rows = $db->query('SELECT * FROM activities ORDER BY sort_order ASC, id ASC');

pcr_admin_header('Activități', 'activities');
pcr_flash_render();
?>
<div class="panel">
  <h2>Adaugă / editează activitate</h2>
  <p class="hint">Prețurile apar pe formularul de rezervare. Unitatea decide cum se calculează totalul (pe rezervare, pe persoană, pe noapte, pe oră). „La cerere” ascunde prețul pe site — oaspeții doar bifează interesul.</p>
  <form method="post" class="form-grid" id="activity-form">
    <input type="hidden" name="action" value="save" />
    <input type="hidden" name="id" id="act-id" value="0" />
    <label>Slug
      <input name="slug" id="act-slug" required placeholder="atv" />
    </label>
    <label>Nume RO
      <input name="name_ro" id="act-name-ro" required />
    </label>
    <label>Nume EN
      <input name="name_en" id="act-name-en" />
    </label>
    <label>Preț
      <input type="number" step="0.01" min="0" name="price" id="act-price" required />
    </label>
    <label>Monedă
      <input name="currency" id="act-currency" value="RON" maxlength="3" />
    </label>
    <label>Unitate
      <select name="unit" id="act-unit">
        <?php foreach ($units as $k => $label): ?>
          <option value="<?= pcr_h($k) ?>"><?= pcr_h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Ordine
      <input type="number" name="sort_order" id="act-sort" value="0" />
    </label>
    <label class="check-row">
      <input type="checkbox" name="is_active" id="act-active" value="1" checked />
      Activă pe site
    </label>
    <label style="grid-column:1/-1">Descriere RO
      <textarea name="description_ro" id="act-desc-ro" rows="2"></textarea>
    </label>
    <label style="grid-column:1/-1">Descriere EN
      <textarea name="description_en" id="act-desc-en" rows="2"></textarea>
    </label>
    <div class="actions" style="grid-column:1/-1">
      <button class="btn" type="submit">Salvează</button>
      <button class="btn btn-ghost" type="button" id="act-reset">Reset formular</button>
    </div>
  </form>
</div>

<div class="panel">
  <h2>Listă activități</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nume</th>
          <th>Preț</th>
          <th>Unitate</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php while ($r = $rows->fetch_assoc()): ?>
        <tr>
          <td>
            <strong><?= pcr_h($r['name_ro']) ?></strong><br>
            <span class="muted"><?= pcr_h($r['slug']) ?></span>
          </td>
          <td><?= pcr_h(number_format((float) $r['price'], 2)) ?> <?= pcr_h($r['currency']) ?></td>
          <td><?= pcr_h($units[$r['unit']] ?? $r['unit']) ?></td>
          <td><?= !empty($r['is_active']) ? 'Activă' : 'Oprită' ?></td>
          <td>
            <button
              type="button"
              class="btn btn-ghost btn-sm"
              data-edit='<?= pcr_h(json_encode($r, JSON_UNESCAPED_UNICODE)) ?>'
            >Editează</button>
            <form method="post" style="display:inline" onsubmit="return confirm('Ștergi activitatea?')">
              <input type="hidden" name="action" value="delete" />
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
              <button class="btn btn-danger btn-sm" type="submit">Șterge</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<script>
(function () {
  const form = document.getElementById('activity-form');
  const resetBtn = document.getElementById('act-reset');
  function resetForm() {
    form.reset();
    document.getElementById('act-id').value = '0';
    document.getElementById('act-currency').value = 'RON';
    document.getElementById('act-active').checked = true;
  }
  resetBtn.addEventListener('click', resetForm);
  document.querySelectorAll('[data-edit]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const r = JSON.parse(btn.getAttribute('data-edit'));
      document.getElementById('act-id').value = r.id;
      document.getElementById('act-slug').value = r.slug || '';
      document.getElementById('act-name-ro').value = r.name_ro || '';
      document.getElementById('act-name-en').value = r.name_en || '';
      document.getElementById('act-price').value = r.price;
      document.getElementById('act-currency').value = r.currency || 'RON';
      document.getElementById('act-unit').value = r.unit || 'per_booking';
      document.getElementById('act-sort').value = r.sort_order || 0;
      document.getElementById('act-active').checked = String(r.is_active) === '1';
      document.getElementById('act-desc-ro').value = r.description_ro || '';
      document.getElementById('act-desc-en').value = r.description_en || '';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });
})();
</script>
<?php
pcr_admin_footer();
