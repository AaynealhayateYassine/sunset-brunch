<?php
/*
 * App Core Class
 * Parses the URL and dispatches to a controller method.
 * URL format: /controller/method/param1/param2
 */
class Core
{
    protected $currentController = 'Pages';
    protected $currentMethod = 'index';
    protected $params = [];

    public function __construct()
    {
        $url = $this->getUrl();

        // Controller: first URL segment, defaults to Pages when the URL is empty
        if (!empty($url[0])) {
            $controllerName = ucwords(strtolower($url[0]));

            if (!preg_match('/^[A-Za-z]+$/', $controllerName)
                || !file_exists(APPROOT . "/controllers/$controllerName.php")) {
                $this->notFound();
            }

            $this->currentController = $controllerName;
            unset($url[0]);
        }

        require_once APPROOT . '/controllers/' . $this->currentController . '.php';
        $this->currentController = new $this->currentController;

        // Method: second URL segment, defaults to index
        if (isset($url[1])) {
            // Only public, non-magic methods can be reached from a URL
            if (str_starts_with($url[1], '_') || !is_callable([$this->currentController, $url[1]])) {
                $this->notFound();
            }
            $this->currentMethod = $url[1];
            unset($url[1]);
        }

        $this->params = $url ? array_values($url) : [];

        // The number of URL params must match what the method accepts
        $method = new ReflectionMethod($this->currentController, $this->currentMethod);
        $count = count($this->params);
        if ($count < $method->getNumberOfRequiredParameters() || $count > $method->getNumberOfParameters()) {
            $this->notFound();
        }

        call_user_func_array([$this->currentController, $this->currentMethod], $this->params);
    }

    public function getUrl()
    {
        if (isset($_GET['url'])) {
            $url = rtrim($_GET['url'], '/');
            $url = filter_var($url, FILTER_SANITIZE_URL);
            return explode('/', $url);
        }
        return [];
    }

    private function notFound(): never
    {
        http_response_code(404);
        require APPROOT . '/views/pages/404.php';
        exit;
    }
}
