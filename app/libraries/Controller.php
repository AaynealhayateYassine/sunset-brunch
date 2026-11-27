<?php
/*
 * Base controller
 * Loads models and views, sends JSON responses.
 */
class Controller
{
    public function model(string $model)
    {
        require_once APPROOT . "/models/$model.php";
        return new $model();
    }

    public function view(string $view, array $data = [])
    {
        $file = APPROOT . "/views/$view.php";
        if (!file_exists($file)) {
            die('View does not exist');
        }
        require_once $file;
    }

    // Send a JSON response and stop
    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }
}
