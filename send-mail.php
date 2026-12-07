<?php
/**
 * Receives the care enquiry forms and emails them over SMTP.
 * Settings live in mail-config.php (see mail-config.sample.php).
 */
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require __DIR__ . '/PHPMailer/Exception.php';
require __DIR__ . '/PHPMailer/PHPMailer.php';
require __DIR__ . '/PHPMailer/SMTP.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function reply(int $status, bool $ok, string $message): void
{
    http_response_code($status);
    echo json_encode(['ok' => $ok, 'message' => $message]);
    exit;
}

function field(string $name, int $max, bool $multiline = false): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    if (!$multiline) {
        // No line breaks in single-line values (prevents header injection)
        $value = preg_replace('/[\r\n]+/', ' ', $value);
    }
    // One extra character lets the length check below detect values that are too long
    return function_exists('mb_substr') ? mb_substr($value, 0, $max + 1) : substr($value, 0, $max + 1);
}

function length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}

/** Current time in the configured timezone; falls back to UTC if the name is invalid. */
function received(string $timezone): string
{
    try {
        $zone = new DateTimeZone($timezone);
    } catch (\Exception $e) {
        $zone = new DateTimeZone('UTC');
    }
    return (new DateTime('now', $zone))->format('Y-m-d H:i T');
}

const FAILED ='Sorry, your request could not be sent. Please call us at (248) 593-8134.';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    reply(405, false, 'Method not allowed.');
}

// Look outside the public web folder first, then beside this script
$configFile = null;
foreach ([dirname(__DIR__) . '/mail-config.php', __DIR__ . '/mail-config.php'] as $path) {
    if (@is_file($path)) {
        $configFile = $path;
        break;
    }
}
if ($configFile === null) {
    error_log('send-mail: mail-config.php not found');
    reply(500, false, FAILED);
}
$config = require $configFile;

// Spam trap: people never see this field, many bots fill it in
if (field('hp_check', 100) !== '') {
    error_log('send-mail: spam trap filled, nothing sent');
    reply(200, true, 'Thank you. Your request has been sent.');
}

$limits = ['name' => 100, 'email' => 150, 'phone' => 30, 'city' => 100, 'message' => 3000];
$data = [];
foreach ($limits as $name => $max) {
    $data[$name] = field($name, $max, $name === 'message');
    if ($data[$name] === '') {
        reply(422, false, 'Please fill in all the required fields.');
    }
    if (length($data[$name]) > $max) {
        reply(422, false, 'One of the fields is too long.');
    }
}
if (!PHPMailer::validateAddress($data['email'])) {
    reply(422, false, 'Please enter a valid email address.');
}
if (!preg_match('/^[0-9+()\-. ]{7,30}$/', $data['phone'])) {
    reply(422, false, 'Please enter a valid phone number.');
}
$smsConsent = isset($_POST['sms_consent']) ? 'Yes' : 'No';

// Limit each visitor to 5 messages per 10 minutes
$rateFile = sys_get_temp_dir() . '/mail-rate-' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
$recent = array_filter(
    explode(',', (string) @file_get_contents($rateFile)),
    static fn($time) => (int) $time > time() - 600
);
if (count($recent) >= 5) {
    reply(429, false, 'Too many requests. Please try again later or call us.');
}
$recent[] = time();
@file_put_contents($rateFile, implode(',', $recent), LOCK_EX);

try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $config['host'];
    $mail->Port       = (int) $config['port'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $config['username'];
    $mail->Password   = $config['password'];
    $mail->SMTPSecure = $config['secure'] === 'ssl'
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet    = PHPMailer::CHARSET_UTF8;
    $mail->Timeout    = 15;

    $mail->setFrom($config['from_email'], $config['from_name']);
    foreach ((array) $config['to_email'] as $recipient) {
        $mail->addAddress($recipient);
    }
    $mail->addReplyTo($data['email'], $data['name']);

    $mail->Subject = 'New Lead From Website';
    $mail->Body = "Name: {$data['name']}\n"
        . "Email: {$data['email']}\n"
        . "Phone: {$data['phone']}\n"
        . "City: {$data['city']}\n"
        . "SMS consent: {$smsConsent}\n"
        . 'Received: ' . received($config['timezone'] ?? 'UTC') . "\n\n"
        . "How can we help:\n{$data['message']}\n";
    $mail->send();
} catch (\Throwable $e) {
    // Details go to the server log only, never to the visitor
    error_log('send-mail: ' . $e->getMessage());
    reply(500, false, FAILED);
}

reply(200, true, 'Thank you. Your request has been sent.');
