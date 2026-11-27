<?php

/**
* Маршрутизатор для обработки URL запросов
*/
class Router {

    private $routes = [];
    private $moduleRoutes = [];
    private $routeManager;

    public function __construct(?RouteManager $routeManager = null) {
        $this->routeManager = $routeManager ?: new RouteManager();
        $this->moduleRoutes = $this->routeManager->getModuleRoutes();
    }

    public function getRouteManager(): RouteManager {
        return $this->routeManager;
    }

    /**
    * Сопоставляет URI с маршрутом
    * @param string $uri URI для сопоставления
    * @return array|false Данные маршрута или false
    */
    public function match($uri) {
        $uri = $this->cleanUri($uri);

        if ($this->isStaticFile($uri)) {
            return false;
        }

        if ($uri === '') {
            if (isset($this->moduleRoutes[''])) {
                $route = $this->moduleRoutes[''];
                $route['admin'] = !empty($route['admin']);
                return $route;
            }
        }

        foreach ($this->moduleRoutes as $pattern => $route) {
            if ($pattern === '') {
                continue;
            }
            $candidate = $route;
            if ($this->checkPattern($pattern, $uri, $candidate)) {
                $candidate['admin'] = !empty($candidate['admin']);
                return $candidate;
            }
        }

        return false;
    }

    private function checkPattern($pattern, $uri, &$route) {
        if ($pattern === '' && $uri === '') {
            return true;
        }

        $pattern = trim($pattern, '/');
        $uri = trim($uri, '/');

        if (strpos($pattern, '{') === false) {
            return $pattern === $uri;
        }

        $regex = '#^' . preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?<$1>[^/]+)', $pattern) . '$#';

        if (preg_match($regex, $uri, $matches)) {
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            if (!isset($route['params'])) {
                $route['params'] = [];
            }
            $route['params'] = array_merge($route['params'], $params);
            return true;
        }

        return false;
    }

    /**
    * Очищает URI от базового URL (включая установку в подкаталог, когда BASE_URL — полный URL)
    */
    private function cleanUri($uri) {
        $uriPath = parse_url((string)$uri, PHP_URL_PATH);
        if ($uriPath !== null && $uriPath !== false) {
            $uri = $uriPath;
        }

        $baseUrl = defined('BASE_URL') ? (string)BASE_URL : '';
        if ($baseUrl !== '') {
            if (strpos($uri, $baseUrl) === 0) {
                $uri = substr($uri, strlen($baseUrl));
            } else {
                $basePath = rtrim((string)(parse_url($baseUrl, PHP_URL_PATH) ?? ''), '/');
                if ($basePath !== '' && ($uri === $basePath || strpos($uri, $basePath . '/') === 0)) {
                    $uri = substr($uri, strlen($basePath));
                }
            }
        }

        $uri = trim((string)$uri, '/');
        $uri = preg_replace('#/{2,}#', '/', $uri);

        return $uri;
    }

    private function isStaticFile($uri) {
        $staticExtensions = [
            'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'ico', 'svg',
            'woff', 'woff2', 'ttf', 'eot', 'map', 'txt', 'xml'
        ];
        $extension = pathinfo($uri, PATHINFO_EXTENSION);
        return in_array(strtolower($extension), $staticExtensions, true);
    }
}