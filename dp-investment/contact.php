<?php
/* =========================================================
   D&P Investment Company — Contact form handler
   Receives the website form and emails it to the company.
   Settings are in config.php.
   ========================================================= */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$config = require __DIR__ . '/config.php';

function respond(int $code, bool $success, string $message, array $errors = []): void
{
    http_response_code($code);
    echo json_encode(['success' => $success, 'message' => $message, 'errors' => $errors]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(405, false, 'Method not allowed.');
}

/* ---------- Only accept posts from this website ---------- */
$origin = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($origin !== '') {
    $originHost = parse_url($origin, PHP_URL_HOST);
    $serverHost = $_SERVER['HTTP_HOST'] ?? '';
    $serverHost = preg_replace('/:\d+$/', '', $serverHost);
    if ($originHost && $serverHost && strcasecmp($originHost, $serverHost) !== 0) {
        respond(403, false, 'Request not allowed.');
    }
}

/* ---------- Read & clean input ---------- */
function field(string $key, int $max): string
{
    $v = isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
    $v = str_replace("\0", '', $v);
    return mb_substr($v, 0, $max);
}
function oneLine(string $v): string
{
    // Stops email header injection
    return trim(preg_replace('/[\r\n\t]+/', ' ', $v));
}

$name     = oneLine(field('name', 100));
$phone    = oneLine(field('phone', 25));
$email    = oneLine(field('email', 150));
$service  = oneLine(field('service', 60));
$message  = field('message', 3000);
$honeypot = field('website', 200);
$formTime = (int) field('form_time', 20);

/* ---------- Spam checks (silent success so bots learn nothing) ---------- */
if ($honeypot !== '') {
    respond(200, true, 'Thank you.');
}
if ($formTime > 0) {
    $elapsed = (int) floor(microtime(true) * 1000) - $formTime;
    if ($elapsed >= 0 && $elapsed < $config['min_fill_secs'] * 1000) {
        respond(200, true, 'Thank you.');
    }
}

/* ---------- Validation ---------- */
$allowedServices = [
    'Transport & Logistics',
    'Design & Real Estate Management',
    'Equipment Leasing',
    'General Enquiry',
];

$errors = [];
if (mb_strlen($name) < 2) {
    $errors['name'] = 'Please enter your full name.';
}
if (!preg_match('/^\+?[0-9\s\-()]{9,20}$/', $phone)) {
    $errors['phone'] = 'Please enter a valid phone number.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
if (!in_array($service, $allowedServices, true)) {
    $errors['service'] = 'Please choose a service.';
}
if (mb_strlen($message) < 10) {
    $errors['message'] = 'Please tell us a little more (at least 10 characters).';
}
if ($errors) {
    respond(422, false, 'Please correct the highlighted fields.', $errors);
}

/* ---------- Rate limit per visitor ---------- */
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateFile = sys_get_temp_dir() . '/dp_contact_' . hash('sha256', $ip) . '.json';
$now = time();
$hits = [];
if (is_file($rateFile)) {
    $hits = json_decode((string) @file_get_contents($rateFile), true) ?: [];
    $hits = array_values(array_filter($hits, fn($t) => is_int($t) && $t > $now - 3600));
}
if (count($hits) >= (int) $config['max_per_hour']) {
    respond(429, false, 'You have sent several messages already. Please try again later.');
}

/* ---------- Build the email ---------- */
$subject = 'New website enquiry: ' . $service . ' - ' . $name;
$date    = date('d M Y, H:i');

$text = "New enquiry from the D&P Investment Company website\n"
      . "--------------------------------------------------\n\n"
      . "Full Name:  $name\n"
      . "Phone:      $phone\n"
      . "Email:      $email\n"
      . "Service:    $service\n"
      . "Received:   $date\n\n"
      . "Message:\n$message\n\n"
      . "--------------------------------------------------\n"
      . "Reply to this email to respond directly to $name.\n";

$h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$waNumber = preg_replace('/\D+/', '', $phone);
$html = '<!DOCTYPE html><html><body style="margin:0;background:#F5F6F8;font-family:Arial,sans-serif;color:#2B3445">'
    . '<table width="100%" cellpadding="0" cellspacing="0" style="background:#F5F6F8;padding:24px 0"><tr><td align="center">'
    . '<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:6px;overflow:hidden">'
    . '<tr><td style="background:#0B1F3A;padding:22px 28px;border-bottom:4px solid #C9A227">'
    . '<span style="color:#fff;font-size:20px;font-weight:bold">D<span style="color:#C9A227">&amp;</span>P Investment Company</span><br>'
    . '<span style="color:#C9A227;font-size:13px">New website enquiry</span></td></tr>'
    . '<tr><td style="padding:26px 28px"><table width="100%" cellpadding="8" cellspacing="0" style="font-size:15px">'
    . '<tr><td style="color:#5F6B7D;width:140px">Full Name</td><td><strong>' . $h($name) . '</strong></td></tr>'
    . '<tr><td style="color:#5F6B7D">Phone</td><td><a href="tel:' . $h($phone) . '">' . $h($phone) . '</a>'
    . ($waNumber ? ' &middot; <a href="https://wa.me/' . $h($waNumber) . '">WhatsApp</a>' : '') . '</td></tr>'
    . '<tr><td style="color:#5F6B7D">Email</td><td><a href="mailto:' . $h($email) . '">' . $h($email) . '</a></td></tr>'
    . '<tr><td style="color:#5F6B7D">Service</td><td>' . $h($service) . '</td></tr>'
    . '<tr><td style="color:#5F6B7D">Received</td><td>' . $h($date) . '</td></tr>'
    . '</table>'
    . '<p style="color:#5F6B7D;font-size:13px;text-transform:uppercase;letter-spacing:1px;margin:22px 0 8px">Message</p>'
    . '<div style="background:#F5F6F8;border-left:3px solid #C9A227;padding:14px 16px;font-size:15px;line-height:1.6">'
    . nl2br($h($message)) . '</div>'
    . '<p style="font-size:13px;color:#5F6B7D;margin-top:22px">Reply to this email to respond directly to ' . $h($name) . '.</p>'
    . '</td></tr></table></td></tr></table></body></html>';

/* ---------- Send ---------- */
$sent = $config['method'] === 'smtp'
    ? sendSmtp($config, $email, $name, $subject, $text, $html)
    : sendMail($config, $email, $name, $subject, $text, $html);

if (!$sent) {
    error_log('[D&P contact] Email delivery failed for enquiry from ' . $email);
    respond(500, false, 'Sorry, your message could not be sent right now.');
}

$hits[] = $now;
@file_put_contents($rateFile, json_encode($hits), LOCK_EX);

respond(200, true, 'Your message has been sent.');


/* =========================================================
   Helpers
   ========================================================= */

function encodeHeader(string $s): string
{
    return '=?UTF-8?B?' . base64_encode($s) . '?=';
}

function buildMime(array $config, string $replyEmail, string $replyName, string $text, string $html, string &$boundary): string
{
    $boundary = 'dp_' . bin2hex(random_bytes(12));
    return "--$boundary\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($text)) . "\r\n"
        . "--$boundary\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html)) . "\r\n"
        . "--$boundary--\r\n";
}

function sendMail(array $config, string $replyEmail, string $replyName, string $subject, string $text, string $html): bool
{
    $boundary = '';
    $body = buildMime($config, $replyEmail, $replyName, $text, $html, $boundary);
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'From: ' . encodeHeader($config['from_name']) . ' <' . $config['from_email'] . '>',
        'Reply-To: ' . encodeHeader($replyName) . ' <' . $replyEmail . '>',
        'X-Mailer: DP-Website',
    ];
    return @mail(
        $config['recipient_email'],
        encodeHeader($subject),
        $body,
        implode("\r\n", $headers),
        '-f' . $config['from_email']
    );
}

function sendSmtp(array $config, string $replyEmail, string $replyName, string $subject, string $text, string $html): bool
{
    $s = $config['smtp'];
    if (empty($s['password'])) {
        error_log('[D&P contact] SMTP password is empty in config.php');
        return false;
    }

    $remote = ($s['encryption'] === 'ssl' ? 'ssl://' : 'tcp://') . $s['host'] . ':' . $s['port'];
    $fp = @stream_socket_client($remote, $errno, $errstr, (float) $s['timeout']);
    if (!$fp) {
        error_log("[D&P contact] SMTP connect failed: $errstr ($errno)");
        return false;
    }
    stream_set_timeout($fp, (int) $s['timeout']);

    $read = function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };
    $cmd = function (string $command, array $okCodes) use ($fp, $read): bool {
        fwrite($fp, $command . "\r\n");
        $resp = $read();
        if (!in_array((int) substr($resp, 0, 3), $okCodes, true)) {
            $safe = str_starts_with($command, 'AUTH') ? 'AUTH' : $command;
            error_log('[D&P contact] SMTP error after "' . substr($safe, 0, 40) . '": ' . trim($resp));
            return false;
        }
        return true;
    };

    $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $ok = in_array((int) substr($read(), 0, 3), [220], true)
        && $cmd("EHLO $host", [250]);

    if ($ok && $s['encryption'] === 'tls') {
        $ok = $cmd('STARTTLS', [220])
            && stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)
            && $cmd("EHLO $host", [250]);
    }

    $boundary = '';
    $body = buildMime($config, $replyEmail, $replyName, $text, $html, $boundary);
    $fromEmail = $s['username'];

    $headers = 'Date: ' . date('r') . "\r\n"
        . 'From: ' . encodeHeader($config['from_name']) . " <$fromEmail>\r\n"
        . 'To: ' . encodeHeader($config['recipient_name']) . ' <' . $config['recipient_email'] . ">\r\n"
        . 'Reply-To: ' . encodeHeader($replyName) . " <$replyEmail>\r\n"
        . 'Subject: ' . encodeHeader($subject) . "\r\n"
        . 'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $host . ">\r\n"
        . "MIME-Version: 1.0\r\n"
        . 'Content-Type: multipart/alternative; boundary="' . $boundary . "\"\r\n";

    // Dot-stuffing for lines starting with "."
    $data = preg_replace('/^\./m', '..', $headers . "\r\n" . $body);

    $ok = $ok
        && $cmd('AUTH LOGIN', [334])
        && $cmd(base64_encode($s['username']), [334])
        && $cmd(base64_encode($s['password']), [235])
        && $cmd("MAIL FROM:<$fromEmail>", [250])
        && $cmd('RCPT TO:<' . $config['recipient_email'] . '>', [250, 251])
        && $cmd('DATA', [354])
        && $cmd($data . "\r\n.", [250]);

    @fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return $ok;
}
