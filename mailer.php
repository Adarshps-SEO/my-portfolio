<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json; charset=UTF-8');

// Auto-detect Composer or manual PHPMailer installation
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/PHPMailer/src/PHPMailer.php')) {
    require __DIR__ . '/PHPMailer/src/Exception.php';
    require __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require __DIR__ . '/PHPMailer/src/SMTP.php';
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'PHPMailer library not found on the server. Upload the vendor/ or PHPMailer/src/ directory.'
    ]);
    exit;
}

// 1. Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
    exit;
}

// 2. Gmail SMTP & Recipient Configuration
$smtp_host       = 'smtp.gmail.com';
$smtp_port       = 587;
$smtp_secure     = PHPMailer::ENCRYPTION_STARTTLS;
$smtp_user       = 'adarshpsseo@gmail.com';
$smtp_pass       = 'wkrpbignphtpxvsj';
$recipient_email = 'adarshpsseo@gmail.com';

// 3. Parse incoming JSON or standard POST data
$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true);

if (!is_array($data)) {
    $data = $_POST;
}

// 4. Extract and sanitize inputs
$name    = trim((string)($data['name'] ?? ''));
$email   = trim((string)($data['email'] ?? ''));
$inquiry = trim((string)($data['inquiry'] ?? $data['inquiryType'] ?? 'General Inquiry'));
$website = trim((string)($data['website'] ?? ''));
$message = trim((string)($data['message'] ?? ''));

$name    = str_replace(["\r", "\n"], ' ', $name);
$inquiry = str_replace(["\r", "\n"], ' ', $inquiry);

// 5. Validate fields
if ($name === '' || $email === '' || $message === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please fill in your name, email address, and message.'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid email address.'
    ]);
    exit;
}

if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid website URL (including https://) or leave it blank.'
    ]);
    exit;
}

// 6. Configure PHPMailer and send via Gmail SMTP
$mail = new PHPMailer(true);

try {
    $mail->CharSet    = 'UTF-8';
    $mail->isSMTP();
    $mail->Host       = $smtp_host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp_user;
    $mail->Password   = $smtp_pass;
    $mail->SMTPSecure = $smtp_secure;
    $mail->Port       = $smtp_port;

    // Sender & Recipient
    $mail->setFrom($smtp_user, 'Portfolio Contact Form');
    $mail->addAddress($recipient_email);
    $mail->addReplyTo($email, $name);

    // Escape values for HTML body
    $safe_name    = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safe_email   = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safe_inquiry = htmlspecialchars($inquiry, ENT_QUOTES, 'UTF-8');
    $safe_website = $website !== '' ? htmlspecialchars($website, ENT_QUOTES, 'UTF-8') : 'Not provided';
    $safe_message = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));

    // Email Content
    $mail->isHTML(true);
    $mail->Subject = "New Portfolio Inquiry: {$inquiry} ({$name})";
    $mail->Body    = "
        <h2 style='margin:0 0 12px;font-family:sans-serif;'>New Portfolio Inquiry</h2>
        <table cellpadding='6' cellspacing='0' border='0' style='font-family:sans-serif;font-size:14px;'>
            <tr><td><strong>Name:</strong></td><td>{$safe_name}</td></tr>
            <tr><td><strong>Email:</strong></td><td>{$safe_email}</td></tr>
            <tr><td><strong>Inquiry Type:</strong></td><td>{$safe_inquiry}</td></tr>
            <tr><td><strong>Website URL:</strong></td><td>{$safe_website}</td></tr>
        </table>
        <hr style='margin:16px 0;border:none;border-top:1px solid #e2e8f0;'>
        <p style='font-family:sans-serif;font-size:14px;line-height:1.5;'>{$safe_message}</p>
    ";

    $mail->AltBody = "New Portfolio Inquiry\n"
                   . "----------------------------------------\n"
                   . "Name:         {$name}\n"
                   . "Email:        {$email}\n"
                   . "Inquiry Type: {$inquiry}\n"
                   . "Website URL:  " . ($website !== '' ? $website : 'Not provided') . "\n\n"
                   . "Message:\n{$message}\n";

    $mail->send();

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Thank you! Your inquiry has been sent. I will get back to you shortly.'
    ]);
} catch (Exception $e) {
    error_log('Portfolio SMTP Error: ' . $mail->ErrorInfo);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to send your message right now. Please try again later.'
    ]);
}
