<?php

/**
 * Менеджер для управления маршрутами системы
 */
class RouteManager {
    /**
     * @var array Фронтенд маршруты без динамических параметров
     */
    private $controllers = [];

    /**
     * @var array Все маршруты модулей (pattern => routeConfig)
     */
    private $moduleRoutes = [];

    /**
     * @var array|null Кеш загруженных маршрутов модулей
     */
    private static $cachedModuleRoutes = null;

    public function __construct() {
        $this->loadAllRoutes();
    }

    /**
     * Загружает все маршруты из контроллеров
     */
    private function loadAllRoutes() {
        if (self::$cachedModuleRoutes === null) {
            $controllersDir = __DIR__ . '/../controllers/';
            $allRoutes = [];

            if (is_dir($controllersDir)) {
                $modules = glob($controllersDir . '*', GLOB_ONLYDIR) ?: [];
                sort($modules);
                foreach ($modules as $moduleDir) {
                    $moduleName = basename($moduleDir);
                    $routesFile = $moduleDir . '/routes.php';
                    if (file_exists($routesFile)) {
                        $routes = require $routesFile;
                        if (is_array($routes)) {
                            foreach ($routes as $pattern => $route) {
                                if (!isset($allRoutes[$pattern]) && is_array($route)) {
                                    $route['module'] = $route['module'] ?? $moduleName;
                                    $route['admin'] = !empty($route['admin']);
                                    $allRoutes[$pattern] = $route;
                                }
                            }
                        }
                    }
                }
            }

            uksort($allRoutes, function($a, $b) {
                $aHasDynamic = strpos($a, '{') !== false;
                $bHasDynamic = strpos($b, '{') !== false;
                if (!$aHasDynamic && $bHasDynamic) return -1;
                if ($aHasDynamic && !$bHasDynamic) return 1;
                $aParts = count(explode('/', $a));
                $bParts = count(explode('/', $b));
                if ($aParts !== $bParts) return $bParts - $aParts;
                return strlen($b) - strlen($a);
            });

            self::$cachedModuleRoutes = $allRoutes;
        }

        $this->moduleRoutes = self::$cachedModuleRoutes;
        foreach ($this->moduleRoutes as $pattern => $config) {
            if (!empty($config['admin'])) {
                continue;
            }
            if (strpos($pattern, '{') !== false) {
                continue;
            }
            $this->controllers[] = [
                'route' => $pattern,
                'controller' => $config['controller'],
                'action' => $config['action'],
                'module' => $config['module'] ?? ''
            ];
        }
    }

    /**
     * Возвращает все маршруты модулей для Router
     */
    public function getModuleRoutes(): array {
        return $this->moduleRoutes;
    }

    /**
     * Возвращает только административные маршруты
     */
    public function getAdminRoutes(): array {
        return array_filter($this->moduleRoutes, function($route) {
            return !empty($route['admin']);
        });
    }

    public function getFrontendRoutes() {
        return $this->controllers;
    }

    public function getAllPossibleRoutes() {
        $allRoutes = [
            ['route' => '*', 'controller' => 'All', 'action' => 'All', 'name' => 'Все страницы'],
            ['route' => 'home', 'controller' => 'Home', 'action' => 'index', 'name' => 'Главная страница'],
            ['route' => '404', 'controller' => 'Error', 'action' => 'notFound', 'name' => 'Страница 404'],
            ['route' => 'search', 'controller' => 'Search', 'action' => 'index', 'name' => 'Поиск'],
        ];
        foreach ($this->controllers as $route) {
            $allRoutes[] = [
                'route' => $route['route'],
                'controller' => $route['controller'],
                'action' => $route['action'],
                'name' => $this->generateRouteName($route)
            ];
        }
        return $allRoutes;
    }

    private function generateRouteName($route) {
        $controller = $route['controller'];
        $action = $route['action'];
        $names = [
            'Post' => ['index' => 'Список постов', 'show' => 'Страница поста', 'all' => 'Все посты'],
            'Category' => ['index' => 'Список категорий', 'show' => 'Страница категории'],
            'Tag' => ['index' => 'Список тегов', 'show' => 'Страница тега'],
            'User' => ['index' => 'Список пользователей', 'show' => 'Профиль пользователя'],
            'Page' => ['show' => 'Страница']
        ];
        return $names[$controller][$action] ?? ($controller . '::' . $action);
    }
}