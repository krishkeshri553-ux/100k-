<?php
/**
 * Longform Edits — project enquiry handler (runs on Hostinger PHP hosting).
 *
 * POST /api/contact.php  (JSON from the site's form script, or a normal form POST)
 *
 * Delivery:
 *  1. Email to the business inbox via PHP mail() on the hosting server.
 *  2. Confirmation email to the visitor.
 *  3. WhatsApp notification through the official WhatsApp Cloud API — only
 *     when credentials are present in the private config file (see below).
 *
 * Private config (never committed, never inside public_html):
 *   /home/<user>/domains/longformedits.com/lfe-config.php  returning an array:
 *   [
 *     'smtp_pass'      => '<password of hello@longformedits.com>',  // enables SMTP (inbox delivery)
 *     'to_email'       => 'hello@longformedits.com',
 *     'from_email'     => 'hello@longformedits.com',
 *     'wa_token'       => '<WhatsApp Cloud API permanent token>',
 *     'wa_phone_id'    => '<sending phone number ID>',
 *     'wa_notify_to'   => '917782968105',
 *     'wa_template'    => '<approved template name>',   // e.g. new_lead
 *     'wa_template_lang' => 'en',
 *   ]
 * Without it, email defaults below are used and WhatsApp is skipped.
 *
 * Spam protection: honeypot, minimum fill time, per-IP rate limit, strict
 * validation and length limits, header-injection-safe email fields.
 */

declare(strict_types=1);

const MIN_FILL_MS = 3000;
const RATE_LIMIT = 5;          // submissions …
const RATE_WINDOW = 3600;      // … per IP per hour

$config = [
  'to_email' => 'hello@longformedits.com',
  'from_email' => 'hello@longformedits.com',
  'from_name' => 'Longform Edits',
  // SMTP through the business mailbox: authenticated + DKIM-signed, so mail lands in the inbox.
  'smtp_host' => 'smtp.hostinger.com', 'smtp_port' => 465, 'smtp_user' => 'hello@longformedits.com', 'smtp_pass' => '', 'smtp_secure' => 'ssl',
  'wa_token' => '', 'wa_phone_id' => '', 'wa_notify_to' => '917782968105',
  'wa_template' => '', 'wa_template_lang' => 'en',
];
$private = dirname($_SERVER['DOCUMENT_ROOT'] ?? __DIR__ . '/..') . '/lfe-config.php';
if (is_file($private)) {
  $loaded = include $private;
  if (is_array($loaded)) $config = array_merge($config, $loaded);
}

$REQUIRED = [
  'name' => 'Please enter your name.',
  'email' => 'Please enter a valid email address.',
  'phone' => 'Please add a phone / WhatsApp number we can reach you on.',
  'channel' => 'Please add your channel or website (or “Launching soon”).',
  'content_type' => 'Please choose the type of content.',
  'volume' => 'Please choose how many videos you need.',
  'package' => 'Please choose a package, or “Not sure yet”.',
];
$OPTIONAL = ['final_length', 'raw_length', 'budget', 'details'];
$PACKAGES = ['single' => 'Single Video', 'monthly-4' => '4 Videos / month', 'monthly-8' => '8 Videos / month', 'unsure' => 'Not sure yet'];

function clean($v, int $max = 300): string {
  $v = is_string($v) ? $v : '';
  $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
  return mb_substr(trim($v), 0, $max);
}
function one_line(string $v): string { return trim(preg_replace('/[\r\n]+/', ' ', $v) ?? ''); }

function wants_json(): bool { return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'); }
function reply(int $status, array $body, ?string $redirect = null): void {
  if (!wants_json() && $redirect) { header('Location: ' . $redirect, true, 303); exit; }
  http_response_code($status);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($body);
  exit;
}

function read_input(): array {
  $type = $_SERVER['CONTENT_TYPE'] ?? '';
  if (str_contains($type, 'application/json')) {
    $raw = file_get_contents('php://input', false, null, 0, 20000) ?: '';
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
  }
  return $_POST;
}

function validate(array $in, array $REQUIRED, array $OPTIONAL, array $PACKAGES): array {
  $data = []; $fields = [];
  foreach ($REQUIRED as $k => $msg) {
    $data[$k] = one_line(clean($in[$k] ?? ''));
    if ($data[$k] === '') $fields[$k] = $msg;
  }
  if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $fields['email'] = $REQUIRED['email'];
  $digits = preg_replace('/\D/', '', $data['phone']);
  if ($data['phone'] !== '' && (strlen($digits) < 7 || strlen($digits) > 15)) $fields['phone'] = $REQUIRED['phone'];
  if ($data['package'] !== '' && !isset($PACKAGES[$data['package']])) $fields['package'] = $REQUIRED['package'];
  foreach ($OPTIONAL as $k) $data[$k] = $k === 'details' ? clean($in[$k] ?? '', 4000) : one_line(clean($in[$k] ?? ''));
  return [$data, $fields];
}

function is_spam(array $in): bool {
  if (clean($in['company_website'] ?? '') !== '') return true;
  $started = (int)($in['started_at'] ?? 0);
  return $started > 0 && (int)(microtime(true) * 1000) - $started < MIN_FILL_MS;
}

function rate_limited(): bool {
  $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
  $file = sys_get_temp_dir() . '/lfe_rl_' . hash('sha256', $ip);
  $now = time();
  $hits = is_file($file) ? array_filter(array_map('intval', explode(',', (string)file_get_contents($file))), fn($t) => $t > $now - RATE_WINDOW) : [];
  if (count($hits) >= RATE_LIMIT) return true;
  $hits[] = $now;
  @file_put_contents($file, implode(',', $hits), LOCK_EX);
  return false;
}

function rows(array $d, array $PACKAGES): array {
  return [
    'Name' => $d['name'], 'Email' => $d['email'], 'Phone / WhatsApp' => $d['phone'],
    'Channel / website' => $d['channel'], 'Content type' => $d['content_type'],
    'Videos per month' => $d['volume'], 'Final video length' => $d['final_length'] ?: '—',
    'Raw footage length' => $d['raw_length'] ?: '—', 'Package' => $PACKAGES[$d['package']] ?? $d['package'],
    'Budget' => $d['budget'] ?: '—', 'Details' => $d['details'] ?: '—',
  ];
}

/** Minimal SMTP client (implicit TLS on 465, or plain for local tests). Returns true on 250 after DATA. */
function smtp_send(array $c, string $to, string $rawHeaders, string $body): bool {
  $remote = ($c['smtp_secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $c['smtp_host'] . ':' . (int)$c['smtp_port'];
  $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
  $fp = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
  if (!$fp) return false;
  stream_set_timeout($fp, 10);
  $read = function () use ($fp): string { $out = ''; while (($line = fgets($fp, 515)) !== false) { $out .= $line; if (isset($line[3]) && $line[3] === ' ') break; } return $out; };
  $cmd = function (string $line, string $expect) use ($fp, $read): bool { fwrite($fp, $line . "\r\n"); return str_starts_with($read(), $expect); };
  $ok = str_starts_with($read(), '220')
    && $cmd('EHLO longformedits.com', '250')
    && $cmd('AUTH LOGIN', '334') && $cmd(base64_encode($c['smtp_user']), '334') && $cmd(base64_encode($c['smtp_pass']), '235')
    && $cmd('MAIL FROM:<' . $c['from_email'] . '>', '250')
    && $cmd('RCPT TO:<' . $to . '>', '250')
    && $cmd('DATA', '354');
  if ($ok) {
    $data = preg_replace('/^\./m', '..', $rawHeaders . "\r\n\r\n" . $body);   // dot-stuffing
    $ok = $cmd($data . "\r\n.", '250');
  }
  @fwrite($fp, "QUIT\r\n");
  fclose($fp);
  return $ok;
}

function send_mail(string $to, string $subject, string $html, string $text, array $config, ?string $replyTo = null): bool {
  $boundary = 'lfe_' . bin2hex(random_bytes(8));
  $from = sprintf('%s <%s>', $config['from_name'], $config['from_email']);
  $headers = [
    'MIME-Version: 1.0',
    'From: ' . $from,
    'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
  ];
  if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . $replyTo;
  $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n$text\r\n"
        . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n$html\r\n--$boundary--";
  $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
  if ($config['smtp_pass'] !== '') {
    $full = array_merge(['To: ' . $to, 'Subject: ' . $encodedSubject, 'Date: ' . date('r'), 'Message-ID: <' . bin2hex(random_bytes(12)) . '@longformedits.com>'], $headers);
    if (smtp_send($config, $to, implode("\r\n", $full), $body)) return true;
  }
  // Fallback: the hosting server's mail(). Works, but may be filtered as spam until SMTP is configured.
  return mail($to, $encodedSubject, $body, implode("\r\n", $headers), '-f' . $config['from_email']);
}

function notify_whatsapp(array $d, array $config, array $PACKAGES): string {
  if (!$config['wa_token'] || !$config['wa_phone_id'] || !$config['wa_template'] || !function_exists('curl_init')) return 'not_configured';
  // Template body parameters, in order: name, phone, email, package, channel.
  $params = array_map(fn($v) => ['type' => 'text', 'text' => mb_substr($v ?: '—', 0, 200)],
    [$d['name'], $d['phone'], $d['email'], $PACKAGES[$d['package']] ?? $d['package'], $d['channel']]);
  $payload = json_encode([
    'messaging_product' => 'whatsapp',
    'to' => preg_replace('/\D/', '', $config['wa_notify_to']),
    'type' => 'template',
    'template' => ['name' => $config['wa_template'], 'language' => ['code' => $config['wa_template_lang']],
      'components' => [['type' => 'body', 'parameters' => $params]]],
  ]);
  $ch = curl_init('https://graph.facebook.com/v21.0/' . rawurlencode($config['wa_phone_id']) . '/messages');
  curl_setopt_array($ch, [
    CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $config['wa_token'], 'Content-Type: application/json'],
  ]);
  curl_exec($ch);
  $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return $code >= 200 && $code < 300 ? 'sent' : 'failed';
}

// ---------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); reply(405, ['ok' => false, 'error' => 'method_not_allowed']); }

$in = read_input();
if (is_spam($in)) reply(200, ['ok' => true], '/contact/thanks/');           // tell bots "ok"; nothing is sent
[$data, $fields] = validate($in, $REQUIRED, $OPTIONAL, $PACKAGES);
if ($fields) reply(422, ['ok' => false, 'error' => 'invalid', 'fields' => $fields], '/contact/?error=invalid');
if (rate_limited()) reply(429, ['ok' => false, 'error' => 'rate_limited'], '/contact/?error=unavailable');

$r = rows($data, $PACKAGES);
$text = "New project enquiry — longformedits.com\n\n" . implode("\n", array_map(fn($k, $v) => "$k: $v", array_keys($r), $r));
$html = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#111"><h2 style="margin:0 0 12px">New project enquiry</h2><table cellpadding="6" style="border-collapse:collapse">'
  . implode('', array_map(fn($k, $v) => '<tr><td style="color:#555;vertical-align:top;white-space:nowrap"><b>' . htmlspecialchars($k) . '</b></td><td>' . nl2br(htmlspecialchars($v)) . '</td></tr>', array_keys($r), $r))
  . '</table><p style="margin-top:16px"><a href="https://wa.me/' . preg_replace('/\D/', '', $data['phone']) . '">Reply on WhatsApp</a> · <a href="mailto:' . htmlspecialchars($data['email']) . '">Reply by email</a></p></div>';

$sent = send_mail($config['to_email'], 'New enquiry: ' . $data['name'] . ' (' . ($PACKAGES[$data['package']] ?? '') . ')', $html, $text, $config, $data['email']);
if (!$sent) reply(502, ['ok' => false, 'error' => 'delivery_failed'], '/contact/?error=unavailable');

// Visitor confirmation (best effort).
// Fixed text only — no visitor-supplied content, so this can't be abused to relay spam.
$first = 'there';
send_mail($data['email'], 'We received your project details — Longform Edits',
  "<div style=\"font-family:Arial,sans-serif;font-size:15px;color:#111;line-height:1.6\"><p>Hi $first,</p><p>Thanks for telling us about your videos. We've received your details and will reply by email or WhatsApp to confirm scope and how to send your footage.</p><p>Want to talk sooner? Message us on WhatsApp: <a href=\"https://wa.me/917782968105\">+91 77829 68105</a>.</p><p>— Longform Edits<br><a href=\"https://longformedits.com\">longformedits.com</a></p></div>",
  "Hi $first,\n\nThanks for telling us about your videos. We've received your details and will reply by email or WhatsApp to confirm scope and how to send your footage.\n\nWant to talk sooner? WhatsApp us: +91 77829 68105 (https://wa.me/917782968105)\n\n— Longform Edits\nhttps://longformedits.com",
  $config, $config['to_email']);

$wa = notify_whatsapp($data, $config, $PACKAGES);
reply(200, ['ok' => true, 'whatsapp' => $wa], '/contact/thanks/');
