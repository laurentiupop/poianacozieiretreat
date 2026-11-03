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
    // continue
}

/**
 * @return array{ro:string,en:string}
 */
function pcr_price_labels_for_kind(string $kind): array
{
    return match ($kind) {
        'weekday' => [
            'ro' => 'Tarif săptămână (L–J)',
            'en' => 'Weekday rate (Mon–Thu)',
        ],
        'weekend' => [
            'ro' => 'Tarif weekend (V–D)',
            'en' => 'Weekend rate (Fri–Sun)',
        ],
        default => [
            'ro' => 'Tarif pe noapte',
            'en' => 'Price per night',
        ],
    };
}

/**
 * @return 'standard'|'weekday'|'weekend'
 */
function pcr_normalize_rate_kind(string $raw): string
{
    $raw = strtolower(trim($raw));
    return in_array($raw, ['weekday', 'weekend'], true) ? $raw : 'standard';
}

/**
 * Upsert one non-offer rate row for an accommodation + kind.
 */
function pcr_save_rate_row(
    mysqli $db,
    int $id,
    int $accId,
    string $kind,
    string $labelRo,
    string $labelEn,
    float $price,
    string $currency,
    int $minNights,
    ?string $validFrom,
    ?string $validTo,
    ?string $notes,
    int $isOffer,
    ?float $compareAt
): void {
    $hasKind = pcr_column_exists($db, 'prices', 'rate_kind');

    if ($id > 0) {
        if ($hasKind) {
            if ($compareAt === null) {
                $stmt = $db->prepare(
                    'UPDATE prices
                     SET accommodation_id=?, label_ro=?, label_en=?, price_per_night=?, currency=?, rate_kind=?,
                         min_nights=?, valid_from=?, valid_to=?, notes=?, is_offer=?, compare_at_price=NULL
                     WHERE id=?'
                );
                $stmt->bind_param(
                    'issdssisssii',
                    $accId,
                    $labelRo,
                    $labelEn,
                    $price,
                    $currency,
                    $kind,
                    $minNights,
                    $validFrom,
                    $validTo,
                    $notes,
                    $isOffer,
                    $id
                );
            } else {
                $stmt = $db->prepare(
                    'UPDATE prices
                     SET accommodation_id=?, label_ro=?, label_en=?, price_per_night=?, currency=?, rate_kind=?,
                         min_nights=?, valid_from=?, valid_to=?, notes=?, is_offer=?, compare_at_price=?
                     WHERE id=?'
                );
                $stmt->bind_param(
                    'issdssisssidi',
                    $accId,
                    $labelRo,
                    $labelEn,
                    $price,
                    $currency,
                    $kind,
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
        $stmt->execute();
        $stmt->close();
        return;
    }

    // New row — if weekday/weekend non-offer, replace existing same kind for this cabin
    if ($hasKind && $isOffer === 0 && ($kind === 'weekday' || $kind === 'weekend')) {
        $del = $db->prepare(
            'DELETE FROM prices WHERE accommodation_id = ? AND is_offer = 0 AND rate_kind = ?'
        );
        $del->bind_param('is', $accId, $kind);
        $del->execute();
        $del->close();
    }

    if ($hasKind) {
        if ($compareAt === null) {
            $stmt = $db->prepare(
                'INSERT INTO prices (accommodation_id, label_ro, label_en, price_per_night, currency, rate_kind, min_nights, valid_from, valid_to, notes, is_offer, compare_at_price)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)'
            );
            $stmt->bind_param(
                'issdssisssi',
                $accId,
                $labelRo,
                $labelEn,
                $price,
                $currency,
                $kind,
                $minNights,
                $validFrom,
                $validTo,
                $notes,
                $isOffer
            );
        } else {
            $stmt = $db->prepare(
                'INSERT INTO prices (accommodation_id, label_ro, label_en, price_per_night, currency, rate_kind, min_nights, valid_from, valid_to, notes, is_offer, compare_at_price)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'issdssisssid',
                $accId,
                $labelRo,
                $labelEn,
                $price,
                $currency,
                $kind,
                $minNights,
                $validFrom,
                $validTo,
                $notes,
                $isOffer,
                $compareAt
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
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $accId = (int) ($_POST['accommodation_id'] ?? 0);
            $mode = trim((string) ($_POST['rate_mode'] ?? 'standard'));
            $currency = strtoupper(trim((string) ($_POST['currency'] ?? 'RON'))) ?: 'RON';
            $minNights = max(1, (int) ($_POST['min_nights'] ?? 1));
            $validFrom = trim((string) ($_POST['valid_from'] ?? '')) ?: null;
            $validTo = trim((string) ($_POST['valid_to'] ?? '')) ?: null;
            $notes = trim((string) ($_POST['notes'] ?? '')) ?: null;
            $isOffer = !empty($_POST['is_offer']) ? 1 : 0;
            $compareRaw = trim((string) ($_POST['compare_at_price'] ?? ''));
            $compareAt = $compareRaw !== '' ? (float) $compareRaw : null;

            if ($accId < 1) {
                throw new RuntimeException('Alege cazarea.');
            }

            // Special mode: save weekday + weekend together (new rows / replace pair)
            if ($mode === 'weekday_weekend' && $id === 0 && $isOffer === 0) {
                $weekdayPrice = (float) ($_POST['weekday_price'] ?? 0);
                $weekendPrice = (float) ($_POST['weekend_price'] ?? 0);
                if ($weekdayPrice <= 0 || $weekendPrice <= 0) {
                    throw new RuntimeException('Completează prețul pentru săptămână și pentru weekend.');
                }
                $wd = pcr_price_labels_for_kind('weekday');
                $we = pcr_price_labels_for_kind('weekend');
                pcr_save_rate_row(
                    $db,
                    0,
                    $accId,
                    'weekday',
                    $wd['ro'],
                    $wd['en'],
                    $weekdayPrice,
                    $currency,
                    $minNights,
                    $validFrom,
                    $validTo,
                    $notes,
                    0,
                    null
                );
                pcr_save_rate_row(
                    $db,
                    0,
                    $accId,
                    'weekend',
                    $we['ro'],
                    $we['en'],
                    $weekendPrice,
                    $currency,
                    $minNights,
                    $validFrom,
                    $validTo,
                    $notes,
                    0,
                    null
                );
                pcr_flash('Tarife săptămână + weekend salvate.');
                pcr_redirect(pcr_admin_url('prices.php'));
            }

            $kind = pcr_normalize_rate_kind($mode === 'weekday_weekend' ? 'standard' : $mode);
            if ($isOffer) {
                $kind = 'standard';
            }

            $labels = pcr_price_labels_for_kind($kind);
            $labelRo = trim((string) ($_POST['label_ro'] ?? ''));
            $labelEn = trim((string) ($_POST['label_en'] ?? ''));
            if ($kind === 'weekday' || $kind === 'weekend') {
                $labelRo = $labels['ro'];
                $labelEn = $labels['en'];
            }
            if ($labelRo === '') {
                $labelRo = $labels['ro'];
            }
            if ($labelEn === '') {
                $labelEn = $labels['en'];
            }

            $price = (float) ($_POST['price_per_night'] ?? 0);
            if ($price <= 0) {
                throw new RuntimeException('Completează prețul pe noapte.');
            }

            pcr_save_rate_row(
                $db,
                $id,
                $accId,
                $kind,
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
$hasKind = pcr_column_exists($db, 'prices', 'rate_kind');
$prices = $db->query(
    'SELECT p.*, a.name_ro AS acc_name
     FROM prices p
     JOIN accommodations a ON a.id = p.accommodation_id
     ORDER BY p.is_offer DESC, a.sort_order, '
    . ($hasKind ? "FIELD(p.rate_kind, 'weekday', 'weekend', 'standard'), " : '')
    . 'p.valid_from IS NOT NULL, p.valid_from, p.id'
);

$kindLabels = [
    'standard' => 'Standard',
    'weekday' => 'Săptămână (L–J)',
    'weekend' => 'Weekend (V–D)',
];

pcr_admin_header('Prețuri & oferte', 'prices');
pcr_flash_render();
?>
<div class="panel">
  <h2>Adaugă / actualizează preț sau ofertă</h2>
  <p class="muted" style="margin-top:0">
    Poți seta un tarif unic, doar săptămână, doar weekend, sau ambele (L–J + V–D) dintr-o singură salvare.
  </p>
  <form method="post" class="form-grid" id="price-form">
    <input type="hidden" name="action" value="save" />
    <input type="hidden" name="id" id="price-id" value="0" />
    <label>Cazare
      <select name="accommodation_id" id="price-acc" required>
        <?php while ($a = $accommodations->fetch_assoc()): ?>
          <option value="<?= (int) $a['id'] ?>"><?= pcr_h($a['name_ro']) ?></option>
        <?php endwhile; ?>
      </select>
    </label>
    <label>Tip tarif
      <select name="rate_mode" id="price-rate-mode">
        <option value="standard">Standard (orice zi)</option>
        <option value="weekday">Doar săptămână (L–J)</option>
        <option value="weekend">Doar weekend (V–D)</option>
        <option value="weekday_weekend">Săptămână + weekend (ambele)</option>
      </select>
    </label>
    <label id="price-label-ro-wrap">Etichetă RO
      <input name="label_ro" id="price-label-ro" value="Tarif pe noapte" required />
    </label>
    <label id="price-label-en-wrap">Etichetă EN
      <input name="label_en" id="price-label-en" value="Price per night" required />
    </label>
    <label id="price-amount-wrap">Preț / noapte
      <input type="number" step="0.01" min="0" name="price_per_night" id="price-amount" />
    </label>
    <label id="price-weekday-wrap" hidden>Preț săptămână (L–J) / noapte
      <input type="number" step="0.01" min="0" name="weekday_price" id="price-weekday" />
    </label>
    <label id="price-weekend-wrap" hidden>Preț weekend (V–D) / noapte
      <input type="number" step="0.01" min="0" name="weekend_price" id="price-weekend" />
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
          <th>Cazare</th><th>Etichetă</th><th>Tip</th><th>Preț</th><th>Ofertă</th><th>Min</th><th>Perioadă</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php while ($p = $prices->fetch_assoc()): ?>
        <?php
          $kind = $hasKind ? (string) ($p['rate_kind'] ?? 'standard') : 'standard';
          if ($kind === 'standard' && empty($p['is_offer'])) {
              $lr = (string) $p['label_ro'];
              if (str_starts_with($lr, 'Tarif săptămână')) {
                  $kind = 'weekday';
              } elseif (str_starts_with($lr, 'Tarif weekend')) {
                  $kind = 'weekend';
              }
          }
          $p['rate_kind'] = $kind;
        ?>
        <tr>
          <td><?= pcr_h($p['acc_name']) ?></td>
          <td><?= pcr_h($p['label_ro']) ?></td>
          <td><?= pcr_h($kindLabels[$kind] ?? 'Standard') ?></td>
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
const KIND_LABELS = {
  standard: { ro: 'Tarif pe noapte', en: 'Price per night' },
  weekday: { ro: 'Tarif săptămână (L–J)', en: 'Weekday rate (Mon–Thu)' },
  weekend: { ro: 'Tarif weekend (V–D)', en: 'Weekend rate (Fri–Sun)' },
};

function syncRateModeUi() {
  const mode = document.getElementById('price-rate-mode').value;
  const isPair = mode === 'weekday_weekend';
  const isFixed = mode === 'weekday' || mode === 'weekend';
  const offer = document.getElementById('price-offer').checked;
  const editing = document.getElementById('price-id').value !== '0';

  document.getElementById('price-weekday-wrap').hidden = !isPair || offer || editing;
  document.getElementById('price-weekend-wrap').hidden = !isPair || offer || editing;
  document.getElementById('price-amount-wrap').hidden = isPair && !offer && !editing;
  document.getElementById('price-label-ro-wrap').hidden = (isFixed || isPair) && !offer;
  document.getElementById('price-label-en-wrap').hidden = (isFixed || isPair) && !offer;

  const amount = document.getElementById('price-amount');
  const weekday = document.getElementById('price-weekday');
  const weekend = document.getElementById('price-weekend');
  if (isPair && !offer && !editing) {
    amount.removeAttribute('required');
    weekday.setAttribute('required', 'required');
    weekend.setAttribute('required', 'required');
  } else {
    amount.setAttribute('required', 'required');
    weekday.removeAttribute('required');
    weekend.removeAttribute('required');
  }

  if (isFixed && !offer) {
    const labels = KIND_LABELS[mode];
    document.getElementById('price-label-ro').value = labels.ro;
    document.getElementById('price-label-en').value = labels.en;
  }

  // Pair mode is only for new non-offer saves
  const pairOpt = document.querySelector('#price-rate-mode option[value="weekday_weekend"]');
  if (pairOpt) pairOpt.disabled = offer || editing;
  if ((offer || editing) && mode === 'weekday_weekend') {
    document.getElementById('price-rate-mode').value = 'standard';
    syncRateModeUi();
  }
}

function resetPriceForm() {
  document.getElementById('price-id').value = '0';
  document.getElementById('price-rate-mode').value = 'standard';
  document.getElementById('price-label-ro').value = 'Tarif pe noapte';
  document.getElementById('price-label-en').value = 'Price per night';
  document.getElementById('price-amount').value = '';
  document.getElementById('price-weekday').value = '';
  document.getElementById('price-weekend').value = '';
  document.getElementById('price-compare').value = '';
  document.getElementById('price-currency').value = 'RON';
  document.getElementById('price-min').value = '1';
  document.getElementById('price-from').value = '';
  document.getElementById('price-to').value = '';
  document.getElementById('price-notes').value = '';
  document.getElementById('price-offer').checked = false;
  syncRateModeUi();
}

function editPrice(btn) {
  const p = JSON.parse(btn.getAttribute('data-edit'));
  document.getElementById('price-id').value = p.id;
  document.getElementById('price-acc').value = p.accommodation_id;
  const kind = p.rate_kind || 'standard';
  document.getElementById('price-rate-mode').value =
    kind === 'weekday' || kind === 'weekend' ? kind : 'standard';
  document.getElementById('price-label-ro').value = p.label_ro;
  document.getElementById('price-label-en').value = p.label_en;
  document.getElementById('price-amount').value = p.price_per_night;
  document.getElementById('price-weekday').value = '';
  document.getElementById('price-weekend').value = '';
  document.getElementById('price-compare').value = p.compare_at_price || '';
  document.getElementById('price-currency').value = p.currency;
  document.getElementById('price-min').value = p.min_nights;
  document.getElementById('price-from').value = p.valid_from || '';
  document.getElementById('price-to').value = p.valid_to || '';
  document.getElementById('price-notes').value = p.notes || '';
  document.getElementById('price-offer').checked = String(p.is_offer) === '1';
  syncRateModeUi();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

document.getElementById('price-rate-mode').addEventListener('change', syncRateModeUi);
document.getElementById('price-offer').addEventListener('change', syncRateModeUi);
syncRateModeUi();
</script>
<?php pcr_admin_footer(); ?>
