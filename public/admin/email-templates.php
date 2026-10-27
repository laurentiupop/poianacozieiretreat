<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/schema.php';
require_once dirname(__DIR__) . '/includes/mail.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$db = pcr_db();
try {
    pcr_ensure_schema($db);
} catch (Throwable $e) {
    // ignore
}

$templatesMeta = [
    'reservation_guest' => 'Email oaspete (cerere în așteptare)',
    'reservation_admin' => 'Email contact (notificare cerere nouă + linkuri decizie)',
    'reservation_guest_accepted' => 'Email oaspete (acceptată)',
    'reservation_guest_rejected' => 'Email oaspete (respinsă)',
    'reservation_guest_proposed' => 'Email oaspete (propunere alternativă)',
];
$langs = ['ro' => 'Română', 'en' => 'English'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'test_send') {
            $to = trim((string) ($_POST['test_to'] ?? ''));
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Adresa de test nu este validă.');
            }
            if (!pcr_mail_configured()) {
                throw new RuntimeException(
                    'SMTP nu este configurat. Adaugă parola în configMail (SMTP_PASS) și rulează din nou deploy.'
                );
            }
            $ok = pcr_send_mail(
                $to,
                'Test SMTP — ' . PCR_SITE_NAME,
                "Acesta este un email de test de pe panoul admin.\n\n"
                    . 'Server: ' . pcr_load_mail_config()['host'] . "\n"
                    . 'From: ' . pcr_load_mail_config()['from'] . "\n"
                    . 'Ora: ' . date('c') . "\n"
            );
            if (!$ok) {
                throw new RuntimeException('Trimiterea a eșuat. Verifică parola SMTP și logurile PHP pe server.');
            }
            pcr_flash('Email de test trimis către ' . $to . '.');
            pcr_redirect(pcr_admin_url('email-templates.php'));
        }
        if ($action === 'save') {
            $key = (string) ($_POST['template_key'] ?? '');
            $lang = (string) ($_POST['lang'] ?? 'ro');
            $subject = trim((string) ($_POST['subject'] ?? ''));
            $body = trim((string) ($_POST['body'] ?? ''));
            if (!isset($templatesMeta[$key]) || !isset($langs[$lang])) {
                throw new RuntimeException('Șablon invalid.');
            }
            if ($subject === '' || $body === '') {
                throw new RuntimeException('Subiectul și corpul sunt obligatorii.');
            }
            $stmt = $db->prepare(
                'INSERT INTO email_templates (template_key, lang, subject, body)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE subject = VALUES(subject), body = VALUES(body)'
            );
            $stmt->bind_param('ssss', $key, $lang, $subject, $body);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Șablon salvat.');
        }
        if ($action === 'reset') {
            $key = (string) ($_POST['template_key'] ?? '');
            $lang = (string) ($_POST['lang'] ?? 'ro');
            if (!isset($templatesMeta[$key]) || !isset($langs[$lang])) {
                throw new RuntimeException('Șablon invalid.');
            }
            $tpl = pcr_default_email_template($key, $lang);
            $subject = $tpl['subject'];
            $body = $tpl['body'];
            $stmt = $db->prepare(
                'INSERT INTO email_templates (template_key, lang, subject, body)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE subject = VALUES(subject), body = VALUES(body)'
            );
            $stmt->bind_param('ssss', $key, $lang, $subject, $body);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Șablon resetat la valorile implicite.');
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    $q = http_build_query([
        'key' => (string) ($_POST['template_key'] ?? 'reservation_guest'),
        'lang' => (string) ($_POST['lang'] ?? 'ro'),
    ]);
    pcr_redirect(pcr_admin_url('email-templates.php?' . $q));
}

$currentKey = (string) ($_GET['key'] ?? 'reservation_guest');
$currentLang = (string) ($_GET['lang'] ?? 'ro');
if (!isset($templatesMeta[$currentKey])) {
    $currentKey = 'reservation_guest';
}
if (!isset($langs[$currentLang])) {
    $currentLang = 'ro';
}

$current = pcr_get_email_template($db, $currentKey, $currentLang);
$mailCfg = pcr_load_mail_config();
$mailReady = pcr_mail_configured();

pcr_admin_header('Șabloane email', 'email-templates');
pcr_flash_render();
?>
<div class="panel">
  <h2>SMTP (trimitere email)</h2>
  <p class="hint">
    Mesajele de contact, cererile de rezervare și răspunsurile admin folosesc
    <code>contact@poianacozieiretreat.ro</code> prin SMTP SSL (port 465).
    Credențialele stau în <code>configMail</code> pe server (în afara public_html).
  </p>
  <p>
    Status:
    <?php if ($mailReady): ?>
      <span class="badge badge-confirmed">Configurat</span>
    <?php else: ?>
      <span class="badge badge-rejected">Lipsă parolă SMTP</span>
    <?php endif; ?>
    · Host: <code><?= pcr_h((string) $mailCfg['host']) ?></code>
    · Port: <code><?= (int) $mailCfg['port'] ?></code>
    · User: <code><?= pcr_h((string) $mailCfg['user']) ?></code>
  </p>
  <form method="post" class="form-grid" style="margin-top:0.75rem">
    <input type="hidden" name="action" value="test_send" />
    <label>Trimite email de test către
      <input type="email" name="test_to" required maxlength="180"
        value="<?= pcr_h((string) ($_SESSION['admin_email'] ?? PCR_CONTACT_EMAIL)) ?>"
        placeholder="tu@example.com" />
    </label>
    <div class="actions" style="align-self:end">
      <button class="btn" type="submit" <?= $mailReady ? '' : 'disabled title="Configurează SMTP_PASS mai întâi"' ?>>
        Trimite test
      </button>
    </div>
  </form>
</div>

<div class="panel">
  <h2>Alege șablonul</h2>
  <form method="get" class="form-grid">
    <label>Tip
      <select name="key" onchange="this.form.submit()">
        <?php foreach ($templatesMeta as $k => $label): ?>
          <option value="<?= pcr_h($k) ?>" <?= $currentKey === $k ? 'selected' : '' ?>><?= pcr_h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Limbă
      <select name="lang" onchange="this.form.submit()">
        <?php foreach ($langs as $k => $label): ?>
          <option value="<?= pcr_h($k) ?>" <?= $currentLang === $k ? 'selected' : '' ?>><?= pcr_h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </form>
</div>

<div class="panel">
  <h2><?= pcr_h($templatesMeta[$currentKey]) ?> · <?= pcr_h($langs[$currentLang]) ?></h2>
  <p class="hint">
    Variabile:
    <code>{{guest_name}}</code>,
    <code>{{email}}</code>,
    <code>{{phone}}</code>,
    <code>{{stay}}</code>,
    <code>{{check_in}}</code>,
    <code>{{check_out}}</code>,
    <code>{{guests}}</code>,
    <code>{{activities}}</code>,
    <code>{{message}}</code>,
    <code>{{reservation_id}}</code>,
    <code>{{site_name}}</code>,
    <code>{{link_accept}}</code>,
    <code>{{link_reject}}</code>,
    <code>{{link_propose}}</code>,
    <code>{{link_decide}}</code>,
    <code>{{link_google_calendar}}</code>,
    <code>{{proposed_check_in}}</code>,
    <code>{{proposed_check_out}}</code>,
    <code>{{proposed_price}}</code>,
    <code>{{proposed_currency}}</code>,
    <code>{{proposed_note}}</code>
  </p>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="save" />
    <input type="hidden" name="template_key" value="<?= pcr_h($currentKey) ?>" />
    <input type="hidden" name="lang" value="<?= pcr_h($currentLang) ?>" />
    <label style="grid-column:1/-1">Subiect
      <input name="subject" required value="<?= pcr_h($current['subject']) ?>" />
    </label>
    <label style="grid-column:1/-1">Corp (text)
      <textarea name="body" rows="16" required><?= pcr_h($current['body']) ?></textarea>
    </label>
    <div class="actions" style="grid-column:1/-1">
      <button class="btn" type="submit">Salvează șablonul</button>
    </div>
  </form>
  <form method="post" style="margin-top:0.75rem" onsubmit="return confirm('Resetezi la textul implicit?')">
    <input type="hidden" name="action" value="reset" />
    <input type="hidden" name="template_key" value="<?= pcr_h($currentKey) ?>" />
    <input type="hidden" name="lang" value="<?= pcr_h($currentLang) ?>" />
    <button class="btn btn-ghost" type="submit">Resetează la implicit</button>
  </form>
</div>
<?php
pcr_admin_footer();
