<?php
// Database
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sunset_brunch');

// Paths
define('APPROOT', dirname(__DIR__));
define('URLROOT', 'http://localhost/sunset_brunch');

// Restaurant
define('SITENAME', 'Sunset Brunch');
define('RESTAURANT_ADDRESS', 'Avenue Mohammed VI, Corniche, Tanger');
define('RESTAURANT_PHONE', '+212 539 00 00 00');
define('RESTAURANT_EMAIL', 'hello@sunsetbrunch.ma');

// Booking rules — single source of truth for the form, the JS and the server checks
date_default_timezone_set('Africa/Casablanca');
define('TIME_SLOTS', ['12:00', '13:30', '15:00']);
define('MAX_GUESTS_PER_BOOKING', 12);
define('SLOT_CAPACITY', 40);          // max guests per date + time slot
define('MESSAGE_MAX_LENGTH', 500);
define('BOOKING_STATUSES', ['new', 'confirmed', 'cancelled']); // must match the ENUM in the SQL

// Back-office
define('ADMIN_SESSION_TIMEOUT', 30 * 60); // log out after 30 minutes of inactivity

// Anti-spam / brute force (per IP address)
define('BOOKING_RATE_LIMIT', 5);          // max booking attempts...
define('BOOKING_RATE_WINDOW', 10 * 60);   // ...per 10 minutes
define('LOGIN_MAX_ATTEMPTS', 5);          // max failed logins...
define('LOGIN_LOCK_WINDOW', 15 * 60);     // ...per 15 minutes

// Confirmation email
//   'smtp' sends through an SMTP account with PHPMailer (e.g. Gmail) — settings in mail.local.php
//   'log'  writes emails to app/logs/mail.log (default: works without any mail account)
//   'mail' uses PHP mail() (needs a server mail setup), 'off' disables emails
// Secrets live in mail.local.php (not in Git); see mail.local.example.php.
if (file_exists(__DIR__ . '/mail.local.php')) {
    require __DIR__ . '/mail.local.php';
}
defined('MAIL_DRIVER') || define('MAIL_DRIVER', 'log');
defined('MAIL_FROM') || define('MAIL_FROM', 'no-reply@sunsetbrunch.ma');
