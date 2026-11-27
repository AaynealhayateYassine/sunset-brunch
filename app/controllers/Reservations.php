<?php

class Reservations extends Controller
{
    /**
     * POST /reservations/store — AJAX endpoint called by public/js/booking.js
     * Always answers JSON: { success, message, errors?: { field: message } }
     */
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            $this->json(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        // Honeypot: a field hidden from humans. Only bots fill it in.
        // Answer with a fake success so the bot doesn't learn it was caught, and save nothing.
        if (!empty($_POST['website'])) {
            error_log('Booking honeypot triggered from ' . client_ip());
            $this->json(['success' => true, 'message' => 'Thank you! Your booking request has been received.'], 201);
        }

        // Never trust the browser: validate everything again on the server
        [$booking, $errors] = $this->validate($_POST);

        if ($errors) {
            $this->json([
                'success' => false,
                'message' => 'Please check the highlighted fields.',
                'errors' => $errors,
            ], 422);
        }

        $slot = $booking['time_slot'];
        $day = (new DateTimeImmutable($booking['booking_date']))->format('l j F'); // "Sunday 30 November"

        try {
            // Rate limit: at most BOOKING_RATE_LIMIT valid submissions per IP per BOOKING_RATE_WINDOW.
            // Counted after validation, so a guest fixing typos is never blocked.
            $rateLimit = $this->model('RateLimit');
            if ($rateLimit->tooManyAttempts('booking', client_ip(), BOOKING_RATE_LIMIT, BOOKING_RATE_WINDOW)) {
                header('Retry-After: ' . BOOKING_RATE_WINDOW);
                $this->json([
                    'success' => false,
                    'message' => 'Too many booking requests from your connection. Please wait a few minutes or call us on '
                        . RESTAURANT_PHONE . '.',
                ], 429);
            }
            $rateLimit->hit('booking', client_ip());

            $result = $this->model('Reservation')->createIfAvailable($booking);
        } catch (Throwable $e) {
            error_log('Booking failed: ' . $e->getMessage());
            $this->json([
                'success' => false,
                'message' => 'Sorry, we could not save your booking. Please try again or call us on ' . RESTAURANT_PHONE . '.',
            ], 500);
        }

        // Slot capacity reached (SLOT_CAPACITY guests per date + time slot)
        if (!$result['success']) {
            $remaining = $result['remaining'];
            $message = $remaining === 0
                ? "Sorry, the $slot seating on $day is fully booked. Please choose another time or Sunday."
                : "Sorry, only $remaining " . ($remaining === 1 ? 'seat is' : 'seats are')
                  . " left for the $slot seating on $day. Please reduce the number of guests or choose another time.";

            $this->json([
                'success' => false,
                'message' => $message,
                'errors' => ['time_slot' => $remaining === 0 ? 'This seating is full.' : "Only $remaining left."],
            ], 409);
        }

        // The booking is saved: a failed email must not turn it into an error
        $emailSent = send_booking_confirmation($booking);

        $firstName = explode(' ', $booking['full_name'])[0];
        $guests = $booking['guests'] . ($booking['guests'] === 1 ? ' guest' : ' guests');

        $this->json([
            'success' => true,
            'message' => "Thank you, $firstName! Your booking request for $guests on $day at $slot has been received. "
                       . "We'll confirm it shortly by phone or email."
                       . ($emailSent ? " A summary has been sent to {$booking['email']}." : ''),
        ], 201);
    }

    /**
     * Validates and normalises the submitted form.
     * Mirrors the rules in public/js/booking.js (same constants from config.php).
     *
     * @return array{0: array, 1: array<string, string>} [clean booking data, errors by field]
     */
    private function validate(array $input): array
    {
        // Only accept plain strings (rejects arrays like full_name[]=x)
        $get = fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

        $errors = [];
        $data = [];

        // Full name: letters (any language), spaces, apostrophes, dots, hyphens
        $name = preg_replace('/\s+/u', ' ', $get('full_name'));
        if ($name === '') {
            $errors['full_name'] = 'Please enter your full name.';
        } elseif (!preg_match("/^\p{L}[\p{L}\s'.-]{1,99}$/u", $name)) {
            $errors['full_name'] = 'Please use letters only (2 to 100 characters).';
        }
        $data['full_name'] = $name;

        // Phone: Moroccan (05/06/07 + 8 digits) or international (+ or 00, 8-15 digits)
        $phone = preg_replace('/[\s.\-()]/', '', $get('phone'));
        if ($phone === '') {
            $errors['phone'] = 'Please enter your phone number.';
        } elseif (!preg_match('/^(?:0[5-7]\d{8}|(?:\+|00)\d{8,15})$/', $phone)) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        $data['phone'] = $phone;

        // Email
        $email = strtolower($get('email'));
        if ($email === '') {
            $errors['email'] = 'Please enter your email address.';
        } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        $data['email'] = $email;

        // Date: real date, not in the past, a Sunday
        $dateInput = $get('booking_date');
        // "!" resets the time to 00:00; comparing the formatted value rejects things like 2026-02-31
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateInput);
        $today = new DateTimeImmutable('today');
        if ($dateInput === '') {
            $errors['booking_date'] = 'Please choose a date.';
        } elseif (!$date || $date->format('Y-m-d') !== $dateInput) {
            $errors['booking_date'] = 'Please enter a valid date.';
        } elseif ($date < $today) {
            $errors['booking_date'] = 'This date is in the past. Please choose an upcoming Sunday.';
        } elseif ($date->format('w') !== '0') {
            $errors['booking_date'] = 'Brunch is served on Sundays only. Please choose a Sunday.';
        }
        $data['booking_date'] = $dateInput;

        // Time slot: one of the allowed seatings, and not already started if booking for today
        $slot = $get('time_slot');
        if ($slot === '') {
            $errors['time_slot'] = 'Please choose a time slot.';
        } elseif (!in_array($slot, TIME_SLOTS, true)) {
            $errors['time_slot'] = 'Please choose one of the listed time slots.';
        } elseif (!isset($errors['booking_date']) && $date == $today
            && new DateTimeImmutable("$dateInput $slot") <= new DateTimeImmutable()) {
            $errors['time_slot'] = 'This seating has already started today. Please choose a later one.';
        }
        $data['time_slot'] = $slot;

        // Guests: whole number between 1 and MAX_GUESTS_PER_BOOKING
        $guests = filter_var($get('guests'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => MAX_GUESTS_PER_BOOKING],
        ]);
        if ($get('guests') === '') {
            $errors['guests'] = 'Please choose the number of guests.';
        } elseif ($guests === false) {
            $errors['guests'] = 'Bookings are for 1 to ' . MAX_GUESTS_PER_BOOKING . ' guests.';
        }
        $data['guests'] = (int) $guests;

        // Message: optional, limited length
        $message = $get('message');
        if (!mb_check_encoding($message, 'UTF-8')) {
            $errors['message'] = 'Your message contains invalid characters.';
        } elseif (mb_strlen($message) > MESSAGE_MAX_LENGTH) {
            $errors['message'] = 'Your message is too long (' . MESSAGE_MAX_LENGTH . ' characters max).';
        }
        $data['message'] = $message === '' ? null : $message;

        return [$data, $errors];
    }
}
