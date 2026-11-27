<?php

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Sends the "booking request received" email to the guest.
 * Never breaks the booking: any failure is logged and the function returns false.
 */
function send_booking_confirmation(array $booking): bool
{
    if (MAIL_DRIVER === 'off') {
        return false;
    }

    // The address was validated with FILTER_VALIDATE_EMAIL, so it can't contain line breaks
    // (which is what "email header injection" relies on). All other headers are fixed strings.
    $to = $booking['email'];
    $day = (new DateTimeImmutable($booking['booking_date']))->format('l j F Y');
    $subject = 'Your Sunset Brunch booking request — ' . $day;

    $body = implode("\r\n", [
        'Hello ' . $booking['full_name'] . ',',
        '',
        'Thank you for your booking request at ' . SITENAME . '. Here are the details:',
        '',
        '  Date:    ' . $day,
        '  Time:    ' . $booking['time_slot'],
        '  Guests:  ' . $booking['guests'],
        $booking['message'] ? '  Message: ' . $booking['message'] : null,
        '',
        'Our team will confirm your table shortly by phone or email.',
        'Need to change something? Call us on ' . RESTAURANT_PHONE . '.',
        '',
        'See you on Sunday!',
        SITENAME . ' — ' . RESTAURANT_ADDRESS,
    ]);
    $body = str_replace("\r\n\r\n\r\n", "\r\n\r\n", $body); // remove the empty line when there's no message

    if (MAIL_DRIVER === 'smtp') {
        return send_with_smtp($to, $booking['full_name'], $subject, $body);
    }

    $headers = implode("\r\n", [
        'From: ' . SITENAME . ' <' . MAIL_FROM . '>',
        'Reply-To: ' . RESTAURANT_EMAIL,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ]);
    $encodedSubject = mb_encode_mimeheader($subject, 'UTF-8');

    if (MAIL_DRIVER === 'log') {
        $logDir = APPROOT . '/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0775, true);
        }
        $entry = "==== " . date('Y-m-d H:i:s') . " ====\r\nTo: $to\r\nSubject: $subject\r\n$headers\r\n\r\n$body\r\n\r\n";
        return file_put_contents("$logDir/mail.log", $entry, FILE_APPEND | LOCK_EX) !== false;
    }

    $sent = @mail($to, $encodedSubject, $body, $headers);
    if (!$sent) {
        error_log("Confirmation email to $to could not be sent.");
    }
    return $sent;
}

/**
 * Sends a plain-text email through an authenticated SMTP account (Gmail) with PHPMailer.
 * PHP's mail() can't do this on Windows: it has no login and no TLS support.
 */
function send_with_smtp(string $to, string $name, string $subject, string $body): bool
{
    if (!class_exists(PHPMailer::class)) {
        error_log('MAIL_DRIVER is smtp but PHPMailer is not installed. Run: composer install');
        return false;
    }

    $mail = new PHPMailer(true); // true = throw exceptions on errors

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->Port = SMTP_PORT;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout = 10; // seconds: don't keep the guest waiting if the mail server is slow
        $mail->CharSet = PHPMailer::CHARSET_UTF8;

        $mail->setFrom(MAIL_FROM, SITENAME);
        $mail->addReplyTo(RESTAURANT_EMAIL, SITENAME);
        $mail->addAddress($to, $name);

        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $body;

        return $mail->send();
    } catch (MailerException) {
        // ErrorInfo holds the SMTP server's answer (e.g. "Username and Password not accepted")
        error_log("SMTP email to $to failed: " . $mail->ErrorInfo);
        return false;
    }
}
