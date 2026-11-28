<?php
declare(strict_types=1);

use Dotenv\Dotenv;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

require dirname(__DIR__) . '/vendor/autoload.php';
Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

header('Content-Type: application/json; charset=utf-8');
header('Vary: Origin');

function respond(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(['message' => $message]);
    exit;
}

function envValue(string $name): string
{
    $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);
    return is_string($value) ? trim($value) : '';
}

$defaultOrigins = [
    'http://localhost:5173',
    'http://127.0.0.1:5173',
];
$configuredOrigins = array_filter(array_map(
    'trim',
    explode(',', envValue('CONTACT_ALLOWED_ORIGINS'))
));
$allowedOrigins = array_unique(array_merge($defaultOrigins, $configuredOrigins));
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) {
    respond(403, 'This origin is not allowed to use the contact form.');
}

if ($origin !== '') {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Max-Age: 600');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST, OPTIONS');
    respond(405, 'Method not allowed.');
}

try {
    $payload = json_decode(
        file_get_contents('php://input') ?: '',
        true,
        512,
        JSON_THROW_ON_ERROR
    );
} catch (JsonException) {
    respond(400, 'Please submit a valid contact form.');
}

if (!is_array($payload)) {
    respond(400, 'Please submit a valid contact form.');
}

$name = trim(is_string($payload['name'] ?? null) ? $payload['name'] : '');
$email = trim(is_string($payload['email'] ?? null) ? $payload['email'] : '');
$subject = trim(is_string($payload['subject'] ?? null) ? $payload['subject'] : '');
$message = trim(is_string($payload['message'] ?? null) ? $payload['message'] : '');

if ($name === '' || $email === '' || $subject === '' || $message === '') {
    respond(400, 'Please complete every field.');
}

if (
    strlen($name) > 120
    || strlen($email) > 254
    || strlen($subject) > 150
    || strlen($message) > 5000
) {
    respond(400, 'One or more fields exceed the allowed length.');
}

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    respond(400, 'Please enter a valid email address.');
}

if (preg_match('/[\r\n]/', $name) === 1 || preg_match('/[\r\n]/', $subject) === 1) {
    respond(400, 'Name and subject cannot contain line breaks.');
}

$gmailUser = envValue('GMAIL_USER');
$gmailAppPassword = preg_replace('/\s+/', '', envValue('GMAIL_APP_PASSWORD'));
$recipient = envValue('CONTACT_TO_EMAIL');

if (
    $gmailUser === ''
    || $gmailAppPassword === ''
    || $recipient === ''
    || filter_var($gmailUser, FILTER_VALIDATE_EMAIL) === false
    || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false
) {
    error_log('Contact mail configuration is incomplete or invalid.');
    respond(
        503,
        'The contact form is not configured yet. Please email lismerjohnnadonza@gmail.com directly.'
    );
}

try {
    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = 'smtp.gmail.com';
    $mailer->SMTPAuth = true;
    $mailer->Username = $gmailUser;
    $mailer->Password = $gmailAppPassword;
    $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mailer->Port = 465;
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->setFrom($gmailUser, 'Portfolio contact form');
    $mailer->addAddress($recipient);
    $mailer->addReplyTo($email, $name);
    $mailer->Subject = 'Portfolio inquiry: ' . $subject;
    $mailer->isHTML(false);
    $mailer->Body = implode("\n", [
        'New message from your portfolio contact form',
        '',
        'Name: ' . $name,
        'Email: ' . $email,
        'Subject: ' . $subject,
        '',
        'Message:',
        $message,
    ]);
    $mailer->send();
} catch (MailException $exception) {
    error_log('Failed to send portfolio contact email: ' . $exception->getMessage());
    respond(
        502,
        'We could not send your message right now. Please try again or email lismerjohnnadonza@gmail.com directly.'
    );
}

respond(200, 'Thanks! Your message has been sent.');
