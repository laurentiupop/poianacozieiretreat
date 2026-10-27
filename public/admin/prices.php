<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$db = pcr_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $accId = (int) ($_POST['accommodation_id'] ?? 0);
            $labelRo = trim((string) ($_POST['label_ro'] ?? ''));
            $labelEn = trim((string) ($_POST['label_en'] ?? ''));
            $price = (float) ($_POST['price_per_night'] ?? 0);
            $currency = strtoupper(trim((string) ($_POST['currency'] ?? 'RON'))) ?: 'RON';
            $minNights = max(1, (int) ($_POST['min_nights'] ?? 1));
            $validFrom = trim((string) ($_POST['valid_from'] ?? '')) ?: null;
            $validTo = trim((string) ($_POST['valid_to'] ?? '')) ?: null;
            $notes = trim((string) ($_POST['notes'] ?? '')) ?: null;
            $isOffer = !empty($_POST['is_offer']) ? 1 : 0;
            $compareRaw = trim((string) ($_POST['compare_at_price'] ?? ''));
            $compareAt = $compareRaw !== '' ? (float) $compareRaw : null;

            if ($accId < 1 || $labelRo === '' || $price <= 0) {
                throw new RuntimeException('Completează cazarea, eticheta și prețul.');
            }

            if ($id > 0) {
                if ($compareAt === null) {
                    $stmt = $db->prepare(
                        'UPDATE prices SET accommodation_id=?, label_ro=?, label_en=?, price_per_night=?, currency=?, min_nights=?, valid_from=?, valid_to=?, notes=?, is_offer=?, compare_at_price=NULL WHERE id=?'
                    );
                    $stmt->bind_param(
                        'issdsisssii',
                        $accId,
                        $labelRo,
                        $labelEn,
                        $price,
                        $currency,
                        $minNights,
                        $validFrom,
                        $validTo,
                        $notes,
                        $isOffer,
                        $id
                    );
                } else {
                    $stmt = $db->prepare(
                        'UPDATE prices SET accommodation_id=?, label_ro=?, label_en=?, price_per_night=?, currency=?, min_nights=?, valid_from=?, valid_to=?, notes=?, is_offer=?, compare_at_price=? WHERE id=?'
                    );
                    $stmt->bind_param(
                        'issdsisssidi',
                        $accId,
                        $labelRo,
                        $labelEn,
                        $price,
                        $currency,
                        $minNights,
                        $validFrom,
                        $validTo,
                        $notes,
                        $isOffer,
                        $compareAt,
                        $id
                    );
                }
            } elseif ($compareAt === null) {
                $stmt = $db->prepare(
                    'INSERT INTO prices (accommodation_id, label_ro, label_en, price_per_night, currency, min_nights, valid_from, valid_to, notes, is_offer, compare_at_price)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)'
                );
                $stmt->bind_param(
                    'issdsisssi',
                    $accId,
                    $labelRo,
                    $labelEn,
                    $price,
                    $currency,
                    $minNights,
                    $validFrom,
                    $validTo,
                    $notes,
                    $isOffer
                );
            } else {
                $stmt = $db->prepare(
                    'INSERT INTO prices (accommodation_id, label_ro, label_en, price_per_night, currency, min_nights, valid_from, valid_to, notes, is_offer, compare_at_price)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'issdsisssid',
                    $accId,
                    $labelRo,
                    $labelEn,
                    $price,
                    $currency,
                    $minNights,
                    $validFrom,
                    $validTo,
                    $notes,
                    $isOffer,
                    $compareAt
                );
            }

            $stmt->execute();
            $stmt->close();
            pcr_flash($isOffer ? 'Ofertă salvată.' : 'Preț salvat.');
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $db->prepare('DELETE FROM prices WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Preț șters.');
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    pcr_redirect(pcr_admin_url('prices.php'));
}

$accommodations = $db->query('SELECT id, name_ro FROM accommodations WHERE is_active = 1 ORDER BY sort_order');
$prices = $db->query(
    'SELECT p.*, a.name_ro AS acc_name
     FROM prices p
     JOIN accommodations a ON a.id = p.accommodation_id
     ORDER BY p.is_offer DESC, a.sort_order, p.valid_from IS NOT NULL, p.valid_from'
);

pcr_admin_header('Prețuri & oferte', 'prices');
pcr_flash_render();
?>
<div class="panel">
  <h2>Adaugă / actualizează preț sau ofertă</h2>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="save" />
    <input type="hidden" name="id" id="price-id" value="0" />
    <label>Cazare
      <select name="accommodation_id" id="price-acc" required>
        <?php while ($a = $accommodations->fetch_assoc()): ?>
          <option value="<?= (int) $a['id'] ?>"><?= pcr_h($a['name_ro']) ?></option>
        <?php endwhile; ?>
      </select>
    </label>
    <label>Etichetă RO
      <input name="label_ro" id="price-label-ro" value="Tarif pe noapte" required />
    </label>
    <label>Etichetă EN
      <input name="label_en" id="price-label-en" value="Price per night" required />
    </label>
    <label>Preț / noapte
      <input type="number" step="0.01" min="0" name="price_per_night" id="price-amount" required />
    </label>
    <label>Preț vechi (tăiat, opțional)
      <input type="number" step="0.01" min="0" name="compare_at_price" id="price-compare" placeholder="ex. 600" />
    </label>
    <label>Monedă
      <input name="currency" id="price-currency" value="RON" maxlength="3" />
    </label>
    <label>Nopți minime
      <input type="number" min="1" name="min_nights" id="price-min" value="1" />
    </label>
    <label>Valid de la
      <input type="date" name="valid_from" id="price-from" />
    </label>
    <label>Valid până la
      <input type="date" name="valid_to" id="price-to" />
    </label>
    <label class="check-row" style="align-self:end">
      <input type="checkbox" name="is_offer" id="price-offer" value="1" />
      <span>Marchează ca ofertă (apare evidențiat pe site)</span>
    </label>
    <label style="grid-column:1/-1">Note
      <textarea name="notes" id="price-notes"></textarea>
    </label>
    <div class="actions" style="grid-column:1/-1">
      <button class="btn" type="submit">Salvează</button>
      <button class="btn btn-ghost" type="button" onclick="resetPriceForm()">Reset</button>
    </div>
  </form>
</div>

<div class="panel">
  <h2>Lista prețuri & oferte</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Cazare</th><th>Etichetă</th><th>Preț</th><th>Ofertă</th><th>Min</th><th>Perioadă</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php while ($p = $prices->fetch_assoc()): ?>
        <tr>
          <td><?= pcr_h($p['acc_name']) ?></td>
          <td><?= pcr_h($p['label_ro']) ?></td>
          <td>
            <?= pcr_h(number_format((float) $p['price_per_night'], 2)) ?> <?= pcr_h($p['currency']) ?>
            <?php if (!empty($p['compare_at_price'])): ?>
              <span class="price-was"><?= pcr_h(number_format((float) $p['compare_at_price'], 2)) ?></span>
            <?php endif; ?>
          </td>
          <td><?= !empty($p['is_offer']) ? 'Da' : '—' ?></td>
          <td><?= (int) $p['min_nights'] ?></td>
          <td><?= pcr_h(($p['valid_from'] ?: '—') . ' → ' . ($p['valid_to'] ?: '—')) ?></td>
          <td>
            <button
              type="button"
              class="btn btn-ghost"
              data-edit='<?= pcr_h(json_encode($p, JSON_UNESCAPED_UNICODE)) ?>'
              onclick="editPrice(this)"
            >Editează</button>
            <form method="post" style="display:inline" onsubmit="return confirm('Ștergi prețul?')">
              <input type="hidden" name="action" value="delete" />
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>" />
              <button class="btn btn-danger" type="submit">Șterge</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<script>
function resetPriceForm() {
  document.getElementById('price-id').value = '0';
  document.getElementById('price-label-ro').value = 'Tarif pe noapte';
  document.getElementById('price-label-en').value = 'Price per night';
  document.getElementById('price-amount').value = '';
  document.getElementById('price-compare').value = '';
  document.getElementById('price-currency').value = 'RON';
  document.getElementById('price-min').value = '1';
  document.getElementById('price-from').value = '';
  document.getElementById('price-to').value = '';
  document.getElementById('price-notes').value = '';
  document.getElementById('price-offer').checked = false;
}
function editPrice(btn) {
  const p = JSON.parse(btn.getAttribute('data-edit'));
  document.getElementById('price-id').value = p.id;
  document.getElementById('price-acc').value = p.accommodation_id;
  document.getElementById('price-label-ro').value = p.label_ro;
  document.getElementById('price-label-en').value = p.label_en;
  document.getElementById('price-amount').value = p.price_per_night;
  document.getElementById('price-compare').value = p.compare_at_price || '';
  document.getElementById('price-currency').value = p.currency;
  document.getElementById('price-min').value = p.min_nights;
  document.getElementById('price-from').value = p.valid_from || '';
  document.getElementById('price-to').value = p.valid_to || '';
  document.getElementById('price-notes').value = p.notes || '';
  document.getElementById('price-offer').checked = String(p.is_offer) === '1';
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
<?php pcr_admin_footer(); ?>
