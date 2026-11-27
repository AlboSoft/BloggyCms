<?php

/**
* Основной класс приложения
* Управляет инициализацией, маршрутизацией и выполнением запросов
*/
class App {

    /**
    * @var Router Объект маршрутизатора
    */
    private $router;
    
    /**
    * @var Database Объект подключения к базе данных
    */
    private $db;

    /**
    * @var array Загруженные хуки
    */
    private $hooks = [];

    /**
    * @var array Зарегистрированные middleware
    */
    private $middlewares = [];
    
    /**
    * Конструктор класса App
    */
    public function __construct() {
    
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $this->db = Database::getInstance();
        $this->router = new Router();

        $this->registerMiddlewares();
        $this->runMiddlewares();

        $this->initFieldShortcodes();
        $this->loadControllerHooks();

        if (class_exists('Event')) {
            if (method_exists('Event', 'initialize')) {
                Event::initialize();
            }
            Event::trigger('app.init', [
                'db' => $this->db,
                'app' => $this
            ]);
        }

        $debugEnabled = SettingsHelper::get('general', 'debug_mode', false);
        DebugHandler::init($debugEnabled, $this->db);

    }

    /**
    * Регистрация всех middleware
    */
    private function registerMiddlewares() {
        $this->middlewares = [
            'admin' => new AdminAuthMiddleware($this->db)
        ];
    }
    
    /**
    * Запуск всех middleware
    */
    private function runMiddlewares(array $route = []) {
        foreach ($this->middlewares as $name => $middleware) {
            if ($middleware instanceof Middleware) {
                $middleware->setRouteParams($route);
            }
            if (!$middleware->handle()) {
                exit;
            }
        }
    }

    /**
    * Загружает все хуки из папок hooks контроллеров
    */
    private function loadControllerHooks() {
        $controllersPath = __DIR__ . '/../controllers';
        
        if (!is_dir($controllersPath)) {
            return;
        }
        
        $controllers = @scandir($controllersPath) ?: [];
        foreach ($controllers as $controller) {
            if ($controller === '.' || $controller === '..') {
                continue;
            }
            
            $hooksPath = $controllersPath . '/' . $controller . '/hooks';
            
            if (is_dir($hooksPath)) {
                $hookFiles = glob($hooksPath . '/*.php') ?: [];
                foreach ($hookFiles as $hookFile) {
                    try {
                        if (class_exists('ConstantHelper')) {
                            ConstantHelper::ensureFileConstants($hookFile);
                        }
                        require_once $hookFile;
                    } catch (Throwable $e) {
                        if (class_exists('ConstantHelper') && ConstantHelper::handleUndefinedConstantError($e)) {
                            try {
                                require_once $hookFile;
                            } catch (Throwable $retryError) {
                                error_log("Ошибка загрузки хука {$hookFile}: " . $retryError->getMessage());
                            }
                        } else {
                            error_log("Ошибка загрузки хука {$hookFile}: " . $e->getMessage());
                        }
                    }
                }
            }
        }
    }

    /**
    * Загружает все хуки из указанной директории 
    * @param string $hooksPath Путь к папке hooks
    * @param string $controllerName Имя контроллера
    */
    private function loadHooksFromDirectory($hooksPath, $controllerName) {
        $hookFiles = glob($hooksPath . '/*.php') ?: [];
        
        foreach ($hookFiles as $hookFile) {
            try {
                if (class_exists('ConstantHelper')) {
                    ConstantHelper::ensureFileConstants($hookFile);
                }
                require_once $hookFile;
                $hookName = basename($hookFile, '.php');
                $this->hooks[$controllerName][$hookName] = $hookFile;
            } catch (Throwable $e) {
                error_log("Ошибка загрузки хука {$hookFile}: " . $e->getMessage());
            }
        }
    }
    
    /**
    * Инициализация шорткодов для работы с полями
    * Регистрирует базовые шорткоды и делает подключение к БД глобально доступным
    */
    private function initFieldShortcodes() {
        global $db;
        if (empty($db)) {
            $db = $this->db;
        }
        
        try {
            $fieldManager = new FieldManager($this->db);
            $fieldManager->registerFieldShortcodes();
            
            $this->registerBaseShortcodes();
            
        } catch (Exception $e) {}
    }
    
    /**
    * Регистрация базовых шорткодов для работы с полями
    */
    private function registerBaseShortcodes() {
        global $db;
        
        Shortcodes::add('field', function($attrs) use ($db) {
            $fieldName = $attrs['name'] ?? '';
            $entityType = $attrs['type'] ?? '';
            $entityId = isset($attrs['id']) ? (int)$attrs['id'] : 0;
            
            if (empty($fieldName) || empty($entityType) || $entityId <= 0) {
                return $attrs['default'] ?? '';
            }
            
            try {
                $fieldModel = new FieldModel($db);
                $value = $fieldModel->getFieldValue($entityType, $entityId, $fieldName);
                
                return $value !== null ? htmlspecialchars($value) : ($attrs['default'] ?? '');
                
            } catch (Exception $e) {
                return $attrs['default'] ?? '';
            }
        });
        
        Shortcodes::add('field_display', function($attrs) use ($db) {
            $fieldName = $attrs['name'] ?? '';
            $entityType = $attrs['type'] ?? '';
            $entityId = isset($attrs['id']) ? (int)$attrs['id'] : 0;
            
            if (empty($fieldName) || empty($entityType) || $entityId <= 0) {
                return $attrs['default'] ?? '';
            }
            
            try {
                $fieldModel = new FieldModel($db);
                $fieldManager = new FieldManager($db);
                
                $field = $fieldModel->getFieldBySystemName($fieldName, $entityType);
                
                if (!$field) {
                    return $attrs['default'] ?? '';
                }
                
                $value = $fieldModel->getFieldValue($entityType, $entityId, $fieldName);
                
                if ($value === null || $value === '') {
                    return $attrs['default'] ?? '';
                }
                
                $config = json_decode($field['config'] ?? '{}', true);
                return $fieldManager->renderFieldDisplay(
                    $field['type'],
                    $value,
                    $config,
                    $entityType,
                    $entityId
                );
                
            } catch (Exception $e) {
                return $attrs['default'] ?? '';
            }
        });
        
        if (class_exists('FragmentHelper')) {
            if (method_exists('FragmentHelper', 'registerShortcodes')) {
                FragmentHelper::registerShortcodes();
            }
        }
    }
    
    /**
    * Основной метод запуска приложения
    * Определяет маршрут и вызывает соответствующий контроллер
    * @throws Exception Если контроллер или действие не найдены
    */
    public function run() {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $route = $this->router->match($uri);

        if ($route) {
            $controllerName = $route['controller'] . 'Controller';
            $actionName = $route['action'] . 'Action';
            
            if (!class_exists($controllerName)) {
                throw new Exception("Controller class {$controllerName} not found");
            }
            
            $initAttempts = 0;
            while (true) {
                try {
                    $controller = new $controllerName($this->db);
                    break;
                } catch (\Throwable $e) {
                    if ($initAttempts < 10 && class_exists('ConstantHelper') && ConstantHelper::handleUndefinedConstantError($e)) {
                        $initAttempts++;
                        continue;
                    }
                    throw $e;
                }
            }
            
            $systemName = $controller->getSystemName();
            $settingsKey = 'controller_' . $systemName;
            
            $isEnabled = SettingsHelper::get($settingsKey, 'enabled', true);
            
            if (!$isEnabled) {
                $isControllersController = ($route['controller'] === 'Controllers');
                
                if (!$isControllersController) {
                    $this->show404();
                    return;
                }
            }
            
            $this->runMiddlewares($route);

            $params = $route['params'] ?? [];
            $this->callControllerAction($controller, $actionName, $params);
        } else {
            $this->show404();
        }
    }

    /**
    * Показывает страницу 404
    */
    private function show404() {
        header("HTTP/1.0 404 Not Found");
        
        $currentTemplate = function_exists('get_current_template') ? get_current_template() : DEFAULT_TEMPLATE;
        $template404 = TEMPLATES_PATH . '/' . $currentTemplate . '/404.php';
        if (file_exists($template404)) {
            include $template404;
        } else {
            $fallback404 = TEMPLATES_PATH . '/404.php';
            if (file_exists($fallback404)) {
                include $fallback404;
            } else {
                echo "404 - Page not found";
            }
        }
        exit;
    }
    
    /**
    * Вызов действия контроллера с передачей параметров
    * @param object $controller Объект контроллера
    * @param string $action Название метода действия
    * @param array $params Параметры для передачи в метод
    * @throws Exception Если метод не найден или не хватает параметров
    */
    private function callControllerAction($controller, $action, $params) {
        if (!method_exists($controller, $action)) {
            throw new Exception("Action {$action} not found in controller " . get_class($controller));
        }
    
        $method = new ReflectionMethod($controller, $action);
        $args = [];
        
        foreach ($method->getParameters() as $param) {
            $name = $param->getName();
            if (array_key_exists($name, $params)) {
                $args[] = $params[$name];
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } else {
                throw new Exception("Missing required parameter: {$name}");
            }
        }
    
        $actionAttempts = 0;
        while (true) {
            try {
                call_user_func_array([$controller, $action], $args);
                break;
            } catch (\Throwable $e) {
                if ($actionAttempts < 10 && class_exists('ConstantHelper') && ConstantHelper::handleUndefinedConstantError($e)) {
                    $actionAttempts++;
                    continue;
                }
                throw $e;
            }
        }
    }

    /**
    * Получение объекта маршрутизатора
    * @return Router Объект маршрутизатора
    */
    public function getRouter() {
        return $this->router;
    }

    /**
    * Получение объекта подключения к базе данных
    * @return Database Объект подключения к БД
    */
    public function getDb() {
        return $this->db;
    }
}