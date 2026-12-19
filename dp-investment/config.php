<?php
/* =========================================================
   D&P Investment Company — Contact form settings
   ========================================================= */

return [
    // Where enquiries are delivered
    'recipient_email' => 'dujeanpaul477@gmail.com',
    'recipient_name'  => 'D&P Investment Company',

    // Sender shown on enquiry emails. Use an address on your own domain
    // (for example noreply@yourdomain.rw) so emails are not marked as spam.
    'from_email' => 'noreply@' . preg_replace('/^www\./', '', $_SERVER['SERVER_NAME'] ?? 'localhost'),
    'from_name'  => 'D&P Website',

    /* Delivery method
       'mail' -> PHP's built-in mail() function (works on most cPanel hosting)
       'smtp' -> sends through an SMTP account, e.g. Gmail with an App Password.
                 This is the most reliable option. Fill in the smtp settings below. */
    'method' => 'mail',

    'smtp' => [
        'host'       => 'smtp.gmail.com',
        'port'       => 587,          // 587 = STARTTLS, 465 = SSL
        'encryption' => 'tls',        // 'tls' for 587, 'ssl' for 465
        'username'   => 'dujeanpaul477@gmail.com',
        'password'   => '',           // Gmail App Password (16 characters), NOT the normal password
        'timeout'    => 15,
    ],

    // Spam protection
    'max_per_hour'   => 5,   // maximum messages from one visitor per hour
    'min_fill_secs'  => 3,   // forms submitted faster than this are treated as bots
];
