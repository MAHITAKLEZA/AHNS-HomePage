<?php
/**
 * SMTP settings.
 * 1. Copy this file and name the copy mail-config.php
 * 2. Fill in your details
 * 3. On the server, place mail-config.php one level ABOVE the public web folder
 * Never share the real file or commit it to version control.
 */
return [
    'host'       => 'smtp.example.com',   // Google: smtp.gmail.com | Microsoft 365: smtp.office365.com
    'port'       => 587,                  // 587 with 'tls', or 465 with 'ssl'
    'secure'     => 'tls',
    'username'   => 'your-mailbox@example.com',
    'password'   => '',                   // mailbox or app password

    'from_email' => 'your-mailbox@example.com',  // usually the same as username
    'from_name'  => 'Assured Home Nursing Website',
    'to_email'   => 'support@assurednurse.com',  // where enquiries arrive

    'site_name'  => 'Assured Home Nursing',      // name of this website
    'timezone'   => 'UTC',                       // time shown in emails, e.g. 'America/Detroit'
];
