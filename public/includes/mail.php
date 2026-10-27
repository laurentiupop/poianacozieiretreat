<?php

declare(strict_types=1);

const PCR_CONTACT_EMAIL = 'contact@poianacozieiretreat.ro';
const PCR_SITE_NAME = 'Poiana Coziei Retreat';

/**
 * Load SMTP settings (config.mail.php next to config.db.php, or local configMail).
 *
 * @return array{
 *   host: string,
 *   port: int,
 *   secure: string,
 *   user: string,
 *   pass: string,
 *   from: string,
 *   from_name: string
 * }
 */
function pcr_load_mail_config(): array
{
    static $cached = null;
    if (is_array($cached)) {
        return $cached;
    }

    $defaults = [
        'host' => 'mail.poianacozieiretreat.ro',
        'port' => 465,
        'secure' => 'ssl',
        'user' => PCR_CONTACT_EMAIL,
        'pass' => '',
        'from' => PCR_CONTACT_EMAIL,
        'from_name' => PCR_SITE_NAME,
    ];

    $candidates = [];
    $envPath = getenv('PCR_MAIL_CONFIG');
    if (is_string($envPath) && $envPath !== '') {
        $candidates[] = $envPath;
    }
    $candidates[] = dirname(__DIR__, 2) . '/config.mail.php';
    $candidates[] = dirname(__DIR__, 3) . '/config.mail.php';
    $candidates[] = dirname(__DIR__, 4) . '/config.mail.php';
    $candidates[] = __DIR__ . '/config.mail.php';

    foreach (array_unique($candidates) as $phpConfig) {
        if (!is_file($phpConfig)) {
            continue;
        }
        $loaded = require $phpConfig;
        if (is_array($loaded)) {
            $cached = array_merge($defaults, $loaded);
            $cached['port'] = (int) ($cached['port'] ?: 465);
            return $cached;
        }
    }

    $iniCandidates = [
        dirname(__DIR__, 2) . '/configMail',
        dirname(__DIR__, 3) . '/configMail',
        dirname(__DIR__, 4) . '/configMail',
    ];
    foreach ($iniCandidates as $ini) {
        if (!is_file($ini)) {
            continue;
        }
        $parsed = [];
        foreach (file($ini, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $parsed[trim($key)] = trim($value);
        }
        $cached = array_merge($defaults, [
            'host' => $parsed['SMTP_HOST'] ?? $defaults['host'],
            'port' => (int) ($parsed['SMTP_PORT'] ?? $defaults['port']),
            'secure' => $parsed['SMTP_SECURE'] ?? $defaults['secure'],
            'user' => $parsed['SMTP_USER'] ?? $defaults['user'],
            'pass' => $parsed['SMTP_PASS'] ?? '',
            'from' => $parsed['SMTP_FROM'] ?? $defaults['from'],
            'from_name' => $parsed['SMTP_FROM_NAME'] ?? $defaults['from_name'],
        ]);
        return $cached;
    }

    $cached = $defaults;
    return $cached;
}

function pcr_mail_configured(): bool
{
    $cfg = pcr_load_mail_config();
    return $cfg['pass'] !== '' && $cfg['user'] !== '' && $cfg['host'] !== '';
}

function pcr_mail_encode_subject(string $subject): string
{
    return '=?UTF-8?B?' . base64_encode($subject) . '?=';
}

function pcr_mail_encode_address(string $email, ?string $name = null): string
{
    $email = trim($email);
    if ($name === null || trim($name) === '') {
        return $email;
    }
    $safe = str_replace(['\\', '"'], ['\\\\', '\\"'], trim($name));
    return sprintf('"%s" <%s>', $safe, $email);
}

/**
 * Read one SMTP response line (handles multi-line 250-… replies).
 *
 * @param resource $socket
 */
function pcr_smtp_read($socket): string
{
    $data = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

/**
 * @param resource $socket
 */
function pcr_smtp_cmd($socket, string $cmd, string $expectPrefix): void
{
    fwrite($socket, $cmd . "\r\n");
    $resp = pcr_smtp_read($socket);
    if (!str_starts_with($resp, $expectPrefix)) {
        throw new RuntimeException('SMTP unexpected reply for "' . $cmd . '": ' . trim($resp));
    }
}

/**
 * Send via authenticated SMTP (SSL/TLS). Throws on failure.
 */
function pcr_smtp_send(
    string $to,
    string $subject,
    string $body,
    ?string $replyTo = null,
    ?string $from = null,
): void {
    $cfg = pcr_load_mail_config();
    if ($cfg['pass'] === '') {
        throw new RuntimeException('SMTP password missing (configMail / config.mail.php).');
    }

    $host = $cfg['host'];
    $port = (int) $cfg['port'];
    $secure = strtolower((string) $cfg['secure']);
    $fromEmail = $from ?: $cfg['from'] ?: PCR_CONTACT_EMAIL;
    $fromName = $cfg['from_name'] ?: PCR_SITE_NAME;

    if ($secure === 'ssl' || $secure === 'smtps') {
        $remote = 'ssl://' . $host . ':' . $port;
    } elseif ($secure === 'tls' || $secure === 'starttls') {
        $remote = 'tcp://' . $host . ':' . $port;
    } else {
        $remote = 'tcp://' . $host . ':' . $port;
    }

    $errno = 0;
    $errstr = '';
    $ctx = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ],
    ]);
    $socket = @stream_socket_client(
        $remote,
        $errno,
        $errstr,
        25,
        STREAM_CLIENT_CONNECT,
        $ctx
    );
    if ($socket === false) {
        throw new RuntimeException("SMTP connect failed ({$errno}): {$errstr}");
    }
    stream_set_timeout($socket, 25);

    try {
        $greeting = pcr_smtp_read($socket);
        if (!str_starts_with($greeting, '220')) {
            throw new RuntimeException('SMTP greeting: ' . trim($greeting));
        }

        $ehloHost = 'poianacozieiretreat.ro';
        pcr_smtp_cmd($socket, 'EHLO ' . $ehloHost, '250');

        if ($secure === 'tls' || $secure === 'starttls') {
            pcr_smtp_cmd($socket, 'STARTTLS', '220');
            $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) {
                throw new RuntimeException('SMTP STARTTLS failed');
            }
            pcr_smtp_cmd($socket, 'EHLO ' . $ehloHost, '250');
        }

        pcr_smtp_cmd($socket, 'AUTH LOGIN', '334');
        pcr_smtp_cmd($socket, base64_encode($cfg['user']), '334');
        pcr_smtp_cmd($socket, base64_encode($cfg['pass']), '235');

        pcr_smtp_cmd($socket, 'MAIL FROM:<' . $fromEmail . '>', '250');
        fwrite($socket, 'RCPT TO:<' . $to . ">\r\n");
        $rcpt = pcr_smtp_read($socket);
        if (!str_starts_with($rcpt, '250') && !str_starts_with($rcpt, '251')) {
            throw new RuntimeException('SMTP RCPT failed: ' . trim($rcpt));
        }
        pcr_smtp_cmd($socket, 'DATA', '354');

        $headers = [
            'Date: ' . date('r'),
            'From: ' . pcr_mail_encode_address($fromEmail, $fromName),
            'To: ' . $to,
            'Subject: ' . pcr_mail_encode_subject($subject),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: PoianaCozieiRetreat',
        ];
        if ($replyTo) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }

        // Dot-stuff lines that start with "."
        $safeBody = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $body)) ?? $body;
        $safeBody = str_replace("\n", "\r\n", $safeBody);

        $message = implode("\r\n", $headers) . "\r\n\r\n" . $safeBody . "\r\n.";
        fwrite($socket, $message . "\r\n");
        $dataResp = pcr_smtp_read($socket);
        if (!str_starts_with($dataResp, '250')) {
            throw new RuntimeException('SMTP DATA failed: ' . trim($dataResp));
        }

        fwrite($socket, "QUIT\r\n");
        pcr_smtp_read($socket);
    } finally {
        fclose($socket);
    }
}

/**
 * Send a plain-text email (SMTP when configured, otherwise PHP mail()).
 */
function pcr_send_mail(
    string $to,
    string $subject,
    string $body,
    ?string $replyTo = null,
    ?string $from = null,
): bool {
    if (pcr_mail_configured()) {
        try {
            pcr_smtp_send($to, $subject, $body, $replyTo, $from);
            return true;
        } catch (Throwable $e) {
            error_log('PCR SMTP send failed: ' . $e->getMessage());
            return false;
        }
    }

    $cfg = pcr_load_mail_config();
    $from = $from ?: ($cfg['from'] ?: PCR_CONTACT_EMAIL);
    $headers = [
        'From: ' . pcr_mail_encode_address($from, $cfg['from_name'] ?? PCR_SITE_NAME),
        'X-Mailer: PHP/' . PHP_VERSION,
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    if ($replyTo) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }

    return (bool) @mail(
        $to,
        pcr_mail_encode_subject($subject),
        $body,
        implode("\r\n", $headers)
    );
}

/**
 * Default reservation email templates (RO/EN) when DB row is missing.
 *
 * @return array{subject: string, body: string}
 */
function pcr_default_email_template(string $key, string $lang): array
{
    $lang = $lang === 'ro' ? 'ro' : 'en';

    if ($key === 'reservation_admin') {
        if ($lang === 'ro') {
            return [
                'subject' => 'Cerere rezervare #{{reservation_id}} — {{guest_name}}',
                'body' => "Ai primit o cerere nouă de rezervare (status: în așteptare).\n\n"
                    . "ID: #{{reservation_id}}\n"
                    . "Oaspete: {{guest_name}}\n"
                    . "Email: {{email}}\n"
                    . "Telefon: {{phone}}\n"
                    . "Cazare: {{stay}}\n"
                    . "Check-in: {{check_in}}\n"
                    . "Check-out: {{check_out}}\n"
                    . "Oaspeți: {{guests}}\n"
                    . "Activități:\n{{activities}}\n"
                    . "Mesaj:\n{{message}}\n\n"
                    . "Răspunde din admin (autentificare automată):\n"
                    . "• Acceptă: {{link_accept}}\n"
                    . "• Respinge: {{link_reject}}\n"
                    . "• Propune altă dată/preț: {{link_propose}}\n"
                    . "• Panou decizie: {{link_decide}}\n\n"
                    . "— {{site_name}}\n",
            ];
        }
        return [
            'subject' => 'Booking request #{{reservation_id}} — {{guest_name}}',
            'body' => "You received a new booking request (status: pending).\n\n"
                . "ID: #{{reservation_id}}\n"
                . "Guest: {{guest_name}}\n"
                . "Email: {{email}}\n"
                . "Phone: {{phone}}\n"
                . "Stay: {{stay}}\n"
                . "Check-in: {{check_in}}\n"
                . "Check-out: {{check_out}}\n"
                . "Guests: {{guests}}\n"
                . "Activities:\n{{activities}}\n"
                . "Message:\n{{message}}\n\n"
                . "Respond in admin (auto sign-in):\n"
                . "• Accept: {{link_accept}}\n"
                . "• Reject: {{link_reject}}\n"
                . "• Propose other date/price: {{link_propose}}\n"
                . "• Decision panel: {{link_decide}}\n\n"
                . "— {{site_name}}\n",
        ];
    }

    if ($key === 'reservation_guest_accepted') {
        if ($lang === 'ro') {
            return [
                'subject' => 'Rezervare confirmată #{{reservation_id}} — {{site_name}}',
                'body' => "Bună {{guest_name}},\n\n"
                    . "Cererea ta de rezervare (#{{reservation_id}}) a fost ACCEPTATĂ.\n\n"
                    . "Cazare: {{stay}}\n"
                    . "Check-in: {{check_in}}\n"
                    . "Check-out: {{check_out}}\n"
                    . "Oaspeți: {{guests}}\n"
                    . "Activități:\n{{activities}}\n\n"
                    . "Adaugă în Google Calendar:\n{{link_google_calendar}}\n\n"
                    . "Te așteptăm cu drag!\n{{site_name}}\n",
            ];
        }
        return [
            'subject' => 'Booking confirmed #{{reservation_id}} — {{site_name}}',
            'body' => "Hello {{guest_name}},\n\n"
                . "Your booking request (#{{reservation_id}}) was ACCEPTED.\n\n"
                . "Stay: {{stay}}\n"
                . "Check-in: {{check_in}}\n"
                . "Check-out: {{check_out}}\n"
                . "Guests: {{guests}}\n"
                . "Activities:\n{{activities}}\n\n"
                . "Add to Google Calendar:\n{{link_google_calendar}}\n\n"
                . "We look forward to welcoming you!\n{{site_name}}\n",
        ];
    }

    if ($key === 'reservation_guest_rejected') {
        if ($lang === 'ro') {
            return [
                'subject' => 'Cerere rezervare #{{reservation_id}} — răspuns — {{site_name}}',
                'body' => "Bună {{guest_name}},\n\n"
                    . "Din păcate nu putem confirma cererea #{{reservation_id}} pentru perioada solicitată.\n\n"
                    . "Cazare: {{stay}}\n"
                    . "Check-in cerut: {{check_in}}\n"
                    . "Check-out cerut: {{check_out}}\n\n"
                    . "Ne poți scrie pentru alternative — cu drag te ajutăm.\n\n"
                    . "{{site_name}}\n",
            ];
        }
        return [
            'subject' => 'Booking request #{{reservation_id}} — update — {{site_name}}',
            'body' => "Hello {{guest_name}},\n\n"
                . "Unfortunately we cannot confirm request #{{reservation_id}} for the dates requested.\n\n"
                . "Stay: {{stay}}\n"
                . "Requested check-in: {{check_in}}\n"
                . "Requested check-out: {{check_out}}\n\n"
                . "Please reply if you’d like alternative options — we’re happy to help.\n\n"
                . "{{site_name}}\n",
        ];
    }

    if ($key === 'reservation_guest_proposed') {
        if ($lang === 'ro') {
            return [
                'subject' => 'Propunere alternativă pentru rezervarea #{{reservation_id}} — {{site_name}}',
                'body' => "Bună {{guest_name}},\n\n"
                    . "Pentru cererea #{{reservation_id}} îți propunem o variantă alternativă:\n\n"
                    . "Cazare: {{stay}}\n"
                    . "Perioada cerută: {{check_in}} → {{check_out}}\n"
                    . "Propunere check-in: {{proposed_check_in}}\n"
                    . "Propunere check-out: {{proposed_check_out}}\n"
                    . "Preț propus: {{proposed_price}} {{proposed_currency}}\n"
                    . "Detalii:\n{{proposed_note}}\n\n"
                    . "Răspunde la acest email ca să confirmăm împreună.\n\n"
                    . "Cu drag,\n{{site_name}}\n",
            ];
        }
        return [
            'subject' => 'Alternative proposal for booking #{{reservation_id}} — {{site_name}}',
            'body' => "Hello {{guest_name}},\n\n"
                . "For request #{{reservation_id}} we would like to propose an alternative:\n\n"
                . "Stay: {{stay}}\n"
                . "Requested dates: {{check_in}} → {{check_out}}\n"
                . "Proposed check-in: {{proposed_check_in}}\n"
                . "Proposed check-out: {{proposed_check_out}}\n"
                . "Proposed price: {{proposed_price}} {{proposed_currency}}\n"
                . "Details:\n{{proposed_note}}\n\n"
                . "Please reply to this email so we can confirm together.\n\n"
                . "Warm regards,\n{{site_name}}\n",
        ];
    }

    // reservation_guest (pending confirmation)
    if ($lang === 'ro') {
        return [
            'subject' => 'Cererea ta de rezervare este în așteptare — {{site_name}}',
            'body' => "Bună {{guest_name}},\n\n"
                . "Am primit cererea ta de rezervare (#{{reservation_id}}). Statusul este în așteptare — "
                . "îți vom trimite un răspuns în curând pe email sau telefon.\n\n"
                . "Detalii:\n"
                . "Cazare: {{stay}}\n"
                . "Check-in: {{check_in}}\n"
                . "Check-out: {{check_out}}\n"
                . "Oaspeți: {{guests}}\n"
                . "Activități:\n{{activities}}\n\n"
                . "Dacă ai întrebări, răspunde la acest email sau sună-ne.\n\n"
                . "Cu drag,\n{{site_name}}\n",
        ];
    }

    return [
        'subject' => 'Your booking request is pending — {{site_name}}',
        'body' => "Hello {{guest_name}},\n\n"
            . "We received your booking request (#{{reservation_id}}). It is currently pending — "
            . "we will send you a response soon by email or phone.\n\n"
            . "Details:\n"
            . "Stay: {{stay}}\n"
            . "Check-in: {{check_in}}\n"
            . "Check-out: {{check_out}}\n"
            . "Guests: {{guests}}\n"
            . "Activities:\n{{activities}}\n\n"
            . "If you have questions, reply to this email or call us.\n\n"
            . "Warm regards,\n{{site_name}}\n",
    ];
}

/**
 * @param array<string, string> $vars
 */
function pcr_fill_template(string $text, array $vars): string
{
    $out = $text;
    foreach ($vars as $key => $value) {
        $out = str_replace('{{' . $key . '}}', (string) $value, $out);
    }
    return $out;
}

/**
 * Load template from DB or defaults.
 *
 * @return array{subject: string, body: string}
 */
function pcr_get_email_template(mysqli $db, string $key, string $lang): array
{
    $lang = $lang === 'ro' ? 'ro' : 'en';
    $defaults = pcr_default_email_template($key, $lang);

    try {
        if (!pcr_table_exists($db, 'email_templates')) {
            return $defaults;
        }
        $stmt = $db->prepare(
            'SELECT subject, body FROM email_templates WHERE template_key = ? AND lang = ? LIMIT 1'
        );
        $stmt->bind_param('ss', $key, $lang);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            return [
                'subject' => (string) ($row['subject'] ?: $defaults['subject']),
                'body' => (string) ($row['body'] ?: $defaults['body']),
            ];
        }
    } catch (Throwable $e) {
        // fall through to defaults
    }

    return $defaults;
}

/**
 * @param array<string, string> $vars
 */
function pcr_send_templated_mail(
    mysqli $db,
    string $templateKey,
    string $lang,
    string $to,
    array $vars,
    ?string $replyTo = null,
): bool {
    $tpl = pcr_get_email_template($db, $templateKey, $lang);
    $subject = pcr_fill_template($tpl['subject'], $vars);
    $body = pcr_fill_template($tpl['body'], $vars);
    return pcr_send_mail($to, $subject, $body, $replyTo);
}
