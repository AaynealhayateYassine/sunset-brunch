<?php
/*
 * Base class for back-office controllers (Admin, Dishes).
 * Holds the access checks so every protected page uses exactly the same rules.
 */
abstract class AdminController extends Controller
{
    // Every protected page calls this first
    protected function requireLogin(): void
    {
        if (!isAdminLoggedIn()) {
            redirect('admin/login');
        }

        // Log out after ADMIN_SESSION_TIMEOUT seconds without activity
        if (time() - ($_SESSION['last_activity'] ?? 0) > ADMIN_SESSION_TIMEOUT) {
            $_SESSION = [];
            session_regenerate_id(true);
            redirect('admin/login');
        }
        $_SESSION['last_activity'] = time();

        // Private data: don't let the browser cache it (Back button after logout)
        header('Cache-Control: no-store, private');
    }

    // State-changing actions: POST only, with a valid CSRF token
    protected function requirePostWithCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Method not allowed.');
        }
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid or expired form. Please go back, reload the page and try again.');
        }
    }

    // Shared view data for back-office pages
    protected function adminView(string $view, string $title, array $data = []): void
    {
        $this->view($view, array_merge([
            'title' => $title . ' — ' . SITENAME . ' admin',
            'styles' => ['admin.css'],
            'bodyClass' => 'admin',
            'noindex' => true,
            'flash' => get_flash(),
        ], $data));
    }
}
