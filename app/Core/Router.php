<?php
// app/Core/Router.php

class Router {
    private $routes = [];

    /**
     * Voeg een GET route toe.
     * $params is optioneel (bijv. [$id] bij dynamische routes)
     */
    public function get($uri, $controller, $method, $params = []) {
        $this->addRoute('GET', $uri, $controller, $method, $params);
    }

    /**
     * Voeg een POST route toe.
     */
    public function post($uri, $controller, $method, $params = []) {
        $this->addRoute('POST', $uri, $controller, $method, $params);
    }

    /**
     * Interne functie om route op te slaan.
     */
    private function addRoute($method, $uri, $controller, $action, $params = []) {
        // Zorg dat elke route begint met / en geen trailing slash heeft (tenzij root)
        $uri = '/' . trim($uri, '/');
        if ($uri === '') $uri = '/';
        
        $this->routes[$method][$uri] = [
            'controller' => $controller, 
            'method' => $action,
            'params' => $params // Sla parameters op
        ];
    }

    /**
     * Verwerk het inkomende verzoek.
     */
    public function handleRequest() {
        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
        
        // Pad opschonen (Submap support)
        if ($scriptDir === '/' || $scriptDir === '\\') {
            $uri = $requestUri;
        } else {
            if (strpos($requestUri, $scriptDir) === 0) {
                $uri = substr($requestUri, strlen($scriptDir));
            } else {
                $uri = $requestUri;
            }
        }
        
        $uri = '/' . trim($uri, '/');
        if ($uri === '') $uri = '/';

        $method = $_SERVER['REQUEST_METHOD'];

        // Zoek de route
        if (isset($this->routes[$method][$uri])) {
            $route = $this->routes[$method][$uri];
            // CRUCIAAL: Geef parameters door aan dispatch
            $this->dispatch($route, $route['params'] ?? []);
        } else {
            $this->sendNotFound($uri, $method);
        }
    }

    /**
     * Roep de controller actie aan met parameters.
     */
    private function dispatch($target, $params = []) {
        $controllerName = $target['controller'];
        $actionName = $target['method'];

        if (class_exists($controllerName)) {
            $controller = new $controllerName();
            if (method_exists($controller, $actionName)) {
                // Gebruik call_user_func_array om de parameters ($id) als argumenten door te geven
                // Dit lost de ArgumentCountError op
                call_user_func_array([$controller, $actionName], $params);
            } else {
                die("Method '$actionName' niet gevonden in '$controllerName'");
            }
        } else {
            die("Controller '$controllerName' niet gevonden");
        }
    }

    private function sendNotFound($uri, $method) {
        http_response_code(404);
        echo "<div style='font-family:sans-serif; padding:40px; text-align:center;'>";
        echo "<h1 style='color:#333'>404 - Pagina niet gevonden</h1>";
        echo "<p style='color:#666'>De opgevraagde pagina bestaat niet.</p>";
        
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            echo "<div style='background:#f9f9f9; border:1px solid #ddd; padding:15px; margin-top:20px; text-align:left; display:inline-block;'>";
            echo "<strong>Debug Info:</strong><br>";
            echo "URI: " . htmlspecialchars($uri) . "<br>";
            echo "Method: " . htmlspecialchars($method);
            echo "</div>";
        }
        echo "</div>";
    }
}
?>