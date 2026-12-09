<?php

class ControllerManager {

    private $db;

    private $controllers = [];

    public function __construct($db) {
        $this->db = $db;
        $this->discoverControllers();
    }

    private function discoverControllers() {
        $controllersPath = BASE_PATH . '/system/controllers';
        $this->scanControllersDirectory($controllersPath);
    }

    private function scanControllersDirectory($path) {
        if (!is_dir($path)) return;

        $items = @scandir($path) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;

            $fullPath = $path . '/' . $item;

            if (is_dir($fullPath)) {
                $this->findControllersInDirectory($fullPath, $item);
                $this->scanControllersDirectory($fullPath);
            }
        }
    }

    private function findControllersInDirectory($dirPath, $dirName) {
        $phpFiles = glob($dirPath . '/*.php') ?: [];

        foreach ($phpFiles as $phpFile) {
            $fileName = basename($phpFile, '.php');

            if (preg_match('/(.*)Controller$/', $fileName, $matches)) {
                $controllerName = $matches[1];
                $this->loadControllerInfo($dirName, $controllerName, $phpFile);
            }
        }
    }

    private function loadControllerInfo($dirName, $controllerName, $controllerFile) {

        if (!file_exists($controllerFile)) return;

        try {
            if (class_exists('ConstantHelper')) {
                ConstantHelper::ensureFileConstants($controllerFile);
            }
            require_once $controllerFile;
        } catch (\Throwable $e) {
            if (class_exists('ConstantHelper') && ConstantHelper::handleUndefinedConstantError($e)) {
                try {
                    require_once $controllerFile;
                } catch (\Throwable $retryError) {
                    return;
                }
            } else {
                return;
            }
        }

        $className = basename($controllerFile, '.php');

        if (class_exists($className)) {
            $attempts = 0;
            while (true) {
                try {
                    $controller = new $className($this->db);

                    $info = [
                        'name' => $this->getControllerDisplayName($controllerName),
                        'author' => 'BloggyCMS',
                        'version' => '1.0.0',
                        'has_settings' => false,
                        'description' => '',
                        'class' => $className,
                        'key' => strtolower($dirName),
                        'directory' => $dirName
                    ];

                    if (method_exists($controller, 'getControllerInfo')) {
                        $controllerInfo = $controller->getControllerInfo();
                        $baseDefaultName = defined('LANG_CORE_CONTROLLER_BASE_NAME') ? LANG_CORE_CONTROLLER_BASE_NAME : 'Base Controller';
                        if (isset($controllerInfo['name']) && ($controllerInfo['name'] === 'Base Controller' || $controllerInfo['name'] === $baseDefaultName)) {
                            unset($controllerInfo['name']);
                        }
                        $info = array_merge($info, $controllerInfo);
                    }

                    $manifestFile = dirname($controllerFile) . '/manifest.php';
                    if (is_file($manifestFile)) {
                        if (class_exists('ConstantHelper')) {
                            ConstantHelper::ensureFileConstants($manifestFile);
                        }
                        $manifestData = @include $manifestFile;
                        if (is_array($manifestData)) {
                            $info = array_merge($info, $manifestData);
                        }
                    }

                    $info['has_settings'] = $this->checkControllerHasSettings($dirName, $controllerFile);

                    if (isset($this->controllers[$info['key']])) {
                        $prevClass = $this->controllers[$info['key']]['class'] ?? '';
                        if ($prevClass && method_exists($prevClass, 'getDefaultSettings') && !method_exists($controller, 'getDefaultSettings')) {
                            $info['class'] = $prevClass;
                        }
                    }
                    $this->controllers[$info['key']] = $info;
                    break;
                } catch (\Throwable $e) {
                    if ($attempts < 10 && class_exists('ConstantHelper') && ConstantHelper::handleUndefinedConstantError($e)) {
                        $attempts++;
                        continue;
                    }
                    break;
                }
            }
        }
    }

    private function getControllerDisplayName($controllerName) {
        $name = preg_replace('/^Admin/', '', $controllerName);
        $name = preg_replace('/([a-z])([A-Z])/', '$1 $2', $name);
        return ucfirst($name);
    }

    private function checkControllerHasSettings($dirName, $controllerFile) {
        $controllerDir = dirname($controllerFile);
        $settingsFile = $controllerDir . '/Settings.php';

        if (!file_exists($settingsFile)) {
            return false;
        }

        $fileContent = file_get_contents($settingsFile);

        if (!preg_match('/class\s+(\w+)/', $fileContent, $matches)) {
            return false;
        }

        $className = $matches[1];

        $namespace = '';
        if (preg_match('/namespace\s+([^;]+);/', $fileContent, $nsMatches)) {
            $namespace = $nsMatches[1];
        }

        $hasGetForm = strpos($fileContent, 'static function getForm') !== false ||
                     strpos($fileContent, 'public static function getForm') !== false ||
                     strpos($fileContent, 'function getForm') !== false;
        return $hasGetForm;
    }

    public function getControllersWithSettings() {
        return array_filter($this->controllers, function($controller) {
            return $controller['has_settings'];
        });
    }

    public function getController($key) {
        return $this->controllers[$key] ?? null;
    }

    public function getControllerSettings($key) {
        $settingsModel = new SettingsModel($this->db);
        return $settingsModel->get('controller_' . $key);
    }

    public function saveControllerSettings($key, $settings) {
        $settingsModel = new SettingsModel($this->db);
        return $settingsModel->save('controller_' . $key, $settings);
    }

    public function getControllerSettingsForm($key, $currentSettings) {
        $controller = $this->getController($key);
        if (!$controller || !$controller['has_settings']) {
            return '';
        }

        $controllerDir = BASE_PATH . '/system/controllers/' . $controller['directory'];
        $settingsFile = $controllerDir . '/Settings.php';

        if (!file_exists($settingsFile)) {
            return '';
        }

        $fileContent = file_get_contents($settingsFile);

        if (preg_match('/class\s+(\w+)/', $fileContent, $matches)) {
            $className = $matches[1];

            $namespace = '';
            if (preg_match('/namespace\s+([^;]+);/', $fileContent, $nsMatches)) {
                $namespace = $nsMatches[1] . '\\';
            }

            $fullClassName = $namespace . $className;

            if (class_exists('ConstantHelper')) {
                ConstantHelper::ensureFileConstants($settingsFile);
            }

            try {
                require_once $settingsFile;
            } catch (\Throwable $e) {
                if (class_exists('ConstantHelper') && ConstantHelper::handleUndefinedConstantError($e)) {
                    require_once $settingsFile;
                } else {
                    return '';
                }
            }

            if (class_exists($fullClassName) && method_exists($fullClassName, 'getForm')) {
                $attempts = 0;
                while (true) {
                    try {
                        return $fullClassName::getForm($currentSettings);
                    } catch (\Throwable $e) {
                        if ($attempts < 10 && class_exists('ConstantHelper') && ConstantHelper::handleUndefinedConstantError($e)) {
                            $attempts++;
                            continue;
                        }
                        break;
                    }
                }
            }
        }

        return '';
    }
}