<?php
require_once 'config/config.php';

// Composer packages (PHPMailer)
if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';
}

// Autoload core libraries (Core, Controller, Database)
spl_autoload_register(function ($className) {
    $file = __DIR__ . "/libraries/$className.php";
    if (is_file($file)) {
        require_once $file;
    }
});

require_once 'helpers/session_helper.php';
require_once 'helpers/url_helper.php';
require_once 'helpers/view_helper.php';
require_once 'helpers/csrf_helper.php';
require_once 'helpers/request_helper.php';
require_once 'helpers/mail_helper.php';

// Last-resort handler: log the real error, show a generic message (never a stack trace)
set_exception_handler(function (Throwable $e) {
    error_log('Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Sorry, something went wrong. Please try again later.';
});
