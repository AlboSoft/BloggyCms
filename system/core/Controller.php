<?php

class Controller {

    protected $db;

    protected $app;

    protected $pageTitle = 'BloggyCMS';

    protected $controllerName;

    protected $controllerInfo = [
        'name' => 'Base Controller',
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => false,
        'description' => ''
    ];

    protected $models = [];

    protected $breadcrumbs;

    public function __construct($db, $app = null) {
        $this->db = $db;
        $this->app = $app;

        if (defined('LANG_CORE_CONTROLLER_DEFAULT_PAGE_TITLE') && $this->pageTitle === 'BloggyCMS') {
            $this->pageTitle = LANG_CORE_CONTROLLER_DEFAULT_PAGE_TITLE;
        }
        if (defined('LANG_CORE_CONTROLLER_BASE_NAME') && ($this->controllerInfo['name'] ?? 'Base Controller') === 'Base Controller') {
            $this->controllerInfo['name'] = LANG_CORE_CONTROLLER_BASE_NAME;
        }

        $className = get_class($this);
        $this->controllerName = str_replace('Controller', '', $className);

        if (!defined('CURRENT_CONTROLLER')) {
            define('CURRENT_CONTROLLER', $this->controllerName);
        }
    }

    public function getControllerInfo() {
        return $this->controllerInfo;
    }

    public function getSystemName() {
        $className = get_class($this);
        $name = str_replace('Controller', '', $className);
        return strtolower($name);
    }

    public function getDefaultSettings() {
        return [];
    }

    public function getSettingsPath() {
        $reflection = new ReflectionClass($this);
        return dirname($reflection->getFileName()) . '/Settings.php';
    }

    public function hasSettings() {
        return file_exists($this->getSettingsPath());
    }

    public function render($template, $data = []) {

        $renderEventData = [
            'template' => $template,
            'data' => &$data,
            'controller' => $this
        ];
        Event::trigger('controller.render.before', $renderEventData);

        if (!isset($data['pageTitle'])) {
            $data['pageTitle'] = $this->pageTitle;
        }

        if (!isset($data['breadcrumbs']) && isset($this->breadcrumbs)) {
            $data['breadcrumbs'] = $this->breadcrumbs;
        }

        $data['app'] = $this->app;
        $data['db'] = $this->db;
        $data['userModel'] = new UserModel($this->db);

        extract($data);

        $isAdminTemplate = strpos($template, 'admin/') === 0;
        $currentTemplate = function_exists('get_current_template') ? get_current_template() : DEFAULT_TEMPLATE;
        $templateBase = $isAdminTemplate ? 'default' : $currentTemplate;
        $templateFile = TEMPLATES_PATH . '/' . $templateBase . '/' . $template . '.php';

        if (!file_exists($templateFile)) {
            $fallbackFile = TEMPLATES_PATH . '/default/' . $template . '.php';
            if (file_exists($fallbackFile)) {
                $templateFile = $fallbackFile;
            } else {
                throw new Exception('Template file not found: ' . $templateFile);
            }
        }

        if (class_exists('ConstantHelper')) {
            ConstantHelper::ensureFileConstants($templateFile);
        }

        $templateAttempts = 0;
        while (true) {
            ob_start();
            try {
                include $templateFile;
                $content = ob_get_clean();
                break;
            } catch (\Throwable $e) {
                ob_end_clean();
                if ($templateAttempts < 10 && class_exists('ConstantHelper') && ConstantHelper::handleUndefinedConstantError($e)) {
                    $templateAttempts++;
                    continue;
                }
                throw $e;
            }
        }

        $content = Event::filter('controller.render.content', $content, [
            'template' => $template,
            'data' => $data,
            'controller' => $this
        ]);

        if ($isAdminTemplate) {
            $layoutFile = TEMPLATES_PATH . '/default/admin/layout.php';
        } else {
            $layoutFile = TEMPLATES_PATH . '/' . $currentTemplate . '/front/layout.php';
        }

        if (!file_exists($layoutFile)) {
            throw new Exception('Layout file not found: ' . $layoutFile);
        }

        extract($data);

        $renderAfterData = [
            'template' => $template,
            'content' => &$content,
            'data' => &$data
        ];
        Event::trigger('controller.render.after', $renderAfterData);

        if (class_exists('ConstantHelper')) {
            ConstantHelper::ensureFileConstants($layoutFile);
        }

        $layoutAttempts = 0;
        while (true) {
            ob_start();
            try {
                include $layoutFile;
                echo ob_get_clean();
                break;
            } catch (\Throwable $e) {
                ob_end_clean();
                if ($layoutAttempts < 10 && class_exists('ConstantHelper') && ConstantHelper::handleUndefinedConstantError($e)) {
                    $layoutAttempts++;
                    continue;
                }
                throw $e;
            }
        }
    }

    public function redirect($url) {
        header('Location: ' . $url);
        exit;
    }

    public function processContent(string $content): string {
        if (function_exists('process_shortcodes')) {
            return process_shortcodes($content);
        }
        if (class_exists('Shortcodes')) {
            return Shortcodes::process($content);
        }
        return $content;
    }

    public function setRouteParams($params) {
        $this->routeParams = $params;
    }

    protected function getRouteParam($index) {
        return $this->routeParams[$index] ?? null;
    }

    protected function getRouteParams() {
        return $this->routeParams;
    }

    public function loadModel($modelName, $alias = null) {
        if (substr($modelName, -5) !== 'Model') {
            $modelName .= 'Model';
        }

        if (isset($this->models[$modelName])) {
            return $this->models[$modelName];
        }

        try {
            if (class_exists($modelName)) {
                $model = new $modelName($this->db);
                $alias = $alias ?: lcfirst(str_replace('Model', '', $modelName));
                $this->models[$alias] = $model;
                return $model;
            }
        } catch (Exception $e) {

        }

        return null;
    }

    public function __get($name) {
        if (preg_match('/(.*)Model$/', $name, $matches)) {
            return $this->loadModel($name);
        }

        $modelName = ucfirst($name) . 'Model';
        $model = $this->loadModel($modelName, $name);
        if ($model) {
            return $model;
        }

        $msg = defined('LANG_CORE_CONTROLLER_PROPERTY_NOT_FOUND')
            ? LANG_CORE_CONTROLLER_PROPERTY_NOT_FOUND
            : 'Property %s not found in controller';
        throw new Exception(sprintf($msg, $name));
    }

    public function hasModel($name) {
        $modelName = ucfirst($name) . 'Model';
        return isset($this->models[$name]) || isset($this->models[$modelName]);
    }

    protected function initAdminBreadcrumbs() {
        if (strpos($_SERVER['REQUEST_URI'], ADMIN_URL) !== false && !$this->breadcrumbs) {
            $this->breadcrumbs = new \BreadcrumbsManager($this->db);
            \BreadcrumbsHelper::setManager($this->breadcrumbs);
        }
    }

    public function addBreadcrumb($title, $url = null) {
        if (!$this->breadcrumbs) {
            $this->breadcrumbs = new \BreadcrumbsManager($this->db);
            \BreadcrumbsHelper::setManager($this->breadcrumbs);
        }
        $this->breadcrumbs->add($title, $url);
        return $this;
    }

    public function clearBreadcrumbs() {
        if ($this->breadcrumbs) {
            $this->breadcrumbs->clear();
        }
        return $this;
    }

}