<?php
/**
 * Mail settings for the portfolio contact form.
 *
 * BEST: upload this file ONE LEVEL ABOVE public_html (e.g. /home/USER/mail-config.php)
 * so it can never be downloaded. mailer.php looks there first, then in its own folder.
 */
if (!defined('MAILER_RUNNING')) {
    http_response_code(403);
    exit;
}

return [
    // Gmail account that sends the mail (needs 2-Step Verification ON)
    'smtp_user' => 'adarshpsseo@gmail.com',

    // 16-character Google App Password for the account above (spaces are fine).
    // Create at: https://myaccount.google.com/apppasswords
    'smtp_pass' => 'PASTE_NEW_16_CHAR_APP_PASSWORD',

    // Where inquiries are delivered
    'recipient' => 'adarshpsseo@gmail.com',

    // Tried in order until one works (587 is often blocked on shared hosting; 465 is the fallback)
    'transports' => [
        ['host' => 'smtp.gmail.com', 'port' => 587, 'secure' => 'tls'],
        ['host' => 'smtp.gmail.com', 'port' => 465, 'secure' => 'ssl'],
    ],
    'smtp_auth' => true,

    // If SMTP fails entirely, try the server's own PHP mail() (may land in spam)
    'fallback_php_mail' => true,

    // Secret key for the diagnostic page: mailer.php?check=THIS_KEY
    'check_key' => 'change-me-adarsh-2026',

    // true = show the exact server/SMTP error in the form (turn OFF once working)
    'debug' => true,

    // Anti-spam: max submissions per IP per window
    'rate_limit_max'    => 5,
    'rate_limit_window' => 600, // seconds
];
