<?php

class Admin extends AdminController
{
    /**
     * GET /admin — bookings list (protected), filters: ?date=YYYY-MM-DD&status=new|confirmed|cancelled
     */
    public function index()
    {
        $this->requireLogin();

        $filters = $this->readFilters($_GET);
        $reservations = $this->model('Reservation');

        $this->adminView('admin/index', 'Bookings', [
            'filters' => $filters,
            'statuses' => BOOKING_STATUSES,
            'reservations' => $reservations->findAll($filters['date'], $filters['status']),
            'slotTotals' => $filters['date'] ? $reservations->slotTotals($filters['date']) : [],
        ]);
    }

    /**
     * GET /admin/login — login form
     * POST /admin/login — check credentials
     */
    public function login()
    {
        if (isAdminLoggedIn()) {
            redirect('admin');
        }

        $error = '';
        $username = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

            $rateLimit = $this->model('RateLimit');

            if (!verify_csrf()) {
                $error = 'Your session has expired. Please try again.';
            } elseif ($rateLimit->tooManyAttempts('login', client_ip(), LOGIN_MAX_ATTEMPTS, LOGIN_LOCK_WINDOW)) {
                // Brute-force protection: checked before the password, so guesses stop being tested
                $error = 'Too many failed attempts. Please try again in ' . (LOGIN_LOCK_WINDOW / 60) . ' minutes.';
                http_response_code(429);
            } elseif ($username === '' || $password === '') {
                $error = 'Please enter your username and password.';
            } else {
                $admin = $this->model('AdminUser')->verifyCredentials($username, $password);

                if ($admin) {
                    $rateLimit->clear('login', client_ip());
                    // New session id after login: prevents session fixation
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int) $admin->id;
                    $_SESSION['admin_username'] = $admin->username;
                    $_SESSION['last_activity'] = time();
                    unset($_SESSION['csrf_token']); // fresh CSRF token for the logged-in session
                    redirect('admin');
                }

                // Same message for unknown user and wrong password
                $rateLimit->hit('login', client_ip());
                $error = 'Incorrect username or password.';
            }
            if (http_response_code() === 200) {
                http_response_code(401);
            }
        }

        $this->view('admin/login', [
            'title' => 'Staff login — ' . SITENAME,
            'styles' => ['admin.css'],
            'bodyClass' => 'admin admin--login',
            'noindex' => true,
            'error' => $error,
            'username' => $username,
        ]);
    }

    /**
     * POST /admin/status/{id} — set a booking to confirmed or cancelled
     */
    public function status(string $id)
    {
        $this->requireLogin();
        $this->requirePostWithCsrf();

        // Return to the list with the same filters the staff member was using
        $back = 'admin' . $this->filterQuery($this->readFilters($_POST));

        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = $_POST['new_status'] ?? '';

        // Staff can only move a booking to confirmed or cancelled ("new" is set by the system)
        if ($id === false || !in_array($status, ['confirmed', 'cancelled'], true)) {
            flash('error', 'Invalid request.');
            redirect($back);
        }

        $result = $this->model('Reservation')->updateStatus($id, $status);
        flash($result['success'] ? 'success' : 'error', $result['message']);
        redirect($back);
    }

    /**
     * GET /admin/export — download the bookings as CSV, with the same filters as the list
     */
    public function export()
    {
        $this->requireLogin();

        $filters = $this->readFilters($_GET);
        $rows = $this->model('Reservation')->findAll($filters['date'], $filters['status']);

        $filename = 'sunset-brunch-bookings'
            . ($filters['date'] ? '-' . $filters['date'] : '')
            . ($filters['status'] ? '-' . $filters['status'] : '')
            . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accents (é, —) correctly

        fputcsv($out, ['ID', 'Full name', 'Phone', 'Email', 'Date', 'Time slot', 'Guests', 'Message', 'Status', 'Received at']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r->id,
                $this->csvSafe($r->full_name),
                $r->phone, // validated server-side to digits with an optional leading "+": can't hold a formula
                $this->csvSafe($r->email),
                $r->booking_date,
                substr($r->time_slot, 0, 5),
                $r->guests,
                $this->csvSafe((string) $r->message),
                $r->status,
                $r->created_at,
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * POST /admin/logout
     */
    public function logout()
    {
        $this->requirePostWithCsrf();

        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        session_destroy();

        redirect('admin/login');
    }

    /* ------------------------------------------------------------------
       Helpers
       ------------------------------------------------------------------ */

    // Keep only valid filter values
    private function readFilters(array $source): array
    {
        $date = is_string($source['date'] ?? null) ? $source['date'] : '';
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $status = $source['status'] ?? '';

        return [
            'date' => ($parsed && $parsed->format('Y-m-d') === $date) ? $date : '',
            'status' => in_array($status, BOOKING_STATUSES, true) ? $status : '',
        ];
    }

    // CSV / formula injection: a cell starting with = + - @ (or tab / CR) is run as a formula
    // by Excel. Prefixing it with an apostrophe makes the spreadsheet show it as plain text.
    private function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    private function filterQuery(array $filters): string
    {
        $query = http_build_query(array_filter($filters));
        return $query ? "?$query" : '';
    }
}
