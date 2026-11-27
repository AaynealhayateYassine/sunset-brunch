<?php
/*
 * Email settings — copy this file to mail.local.php and fill it in.
 * mail.local.php is in .gitignore: real passwords never go into Git.
 *
 * Gmail:
 *   1. Turn on 2-Step Verification on the Google account.
 *   2. Create an App password: https://myaccount.google.com/apppasswords
 *   3. Paste the 16-character app password below (not your normal Gmail password).
 */

define('MAIL_DRIVER', 'smtp');               // smtp | log | mail | off

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_ENCRYPTION', 'tls');            // 'tls' (STARTTLS, port 587) or 'ssl' (port 465)
define('SMTP_USERNAME', 'yassin.aaynealhayate@gmail.com');
define('SMTP_PASSWORD', 'qibg vmjo tzki ydxk');

// Gmail always sends from the account you log in with, so use the same address here
define('MAIL_FROM', 'yassin.aaynealhayate@gmail.com');
