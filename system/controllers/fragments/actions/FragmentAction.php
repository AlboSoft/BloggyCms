<?php

namespace fragments\actions;

abstract class FragmentAction {

    protected $db;
    protected $params;
    protected $controller;
    protected $fragmentModel;
    protected $entryModel;
    protected $fieldModel;
    protected $fieldManager;
    protected $breadcrumbs;
    protected $pageTitle;

    public function __construct($db, $params = []) {
        $this->db = $db;
        $this->params = $params;
        $this->fragmentModel = new \FragmentModel($db);
        $this->entryModel = new \FragmentEntryModel($db);
        $this->fieldModel = new \FieldModel($db);
        $this->fieldManager = new \FieldManager($db);
        $this->breadcrumbs = new \BreadcrumbsManager($db);
        $this->pageTitle = '';
        \BreadcrumbsHelper::setManager($this->breadcrumbs);
    }

    public function setController($controller) {
        $this->controller = $controller;
    }

    abstract public function execute();

    protected function addBreadcrumb($title, $url = null) {
        $this->breadcrumbs->add($title, $url);
        return $this;
    }

    protected function setPageTitle($title) {
        $this->pageTitle = $title;
        return $this;
    }

    protected function render($template, $data = []) {
        if (!$this->controller) {
            throw new \Exception('Controller not set for Action');
        }

        if (!isset($data['breadcrumbs'])) {
            $data['breadcrumbs'] = $this->breadcrumbs;
        }

        if (!isset($data['title']) && $this->pageTitle) {
            $data['title'] = $this->pageTitle;
        }

        $this->controller->render($template, $data);
    }

    protected function redirect($url) {
        if ($this->controller) {
            $this->controller->redirect($url);
        } else {
            header('Location: ' . $url);
            exit;
        }
    }

    protected function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    protected function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    protected function getBreadcrumbs() {
        return $this->breadcrumbs;
    }

    protected function generateUniqueSystemName($name, $excludeId = null) {
        $baseName = $this->sanitizeSystemName($name);
        $systemName = $baseName;
        $counter = 1;

        while ($this->fragmentModel->isSystemNameExists($systemName, $excludeId)) {
            $systemName = $baseName . '_' . $counter;
            $counter++;
        }

        return $systemName;
    }

    protected function sanitizeSystemName($name) {
        $name = mb_strtolower($name, 'UTF-8');
        $name = preg_replace('/[^a-z0-9_]/', '_', $name);
        $name = preg_replace('/_+/', '_', $name);
        $name = trim($name, '_');
        return $name;
    }

    protected function handleFragmentAssets($postSettings) {
        $cssFiles = [];
        if (!empty($_POST['css_files'])) {
            foreach ($_POST['css_files'] as $cssFile) {
                $cssFile = trim($cssFile);
                if (!empty($cssFile)) {
                    $cssFiles[] = $cssFile;
                }
            }
        }
        $postSettings['css_files'] = json_encode($cssFiles);

        $jsFiles = [];
        if (!empty($_POST['js_files'])) {
            foreach ($_POST['js_files'] as $jsFile) {
                $jsFile = trim($jsFile);
                if (!empty($jsFile)) {
                    $jsFiles[] = $jsFile;
                }
            }
        }
        $postSettings['js_files'] = json_encode($jsFiles);

        $postSettings['inline_css'] = trim($_POST['inline_css'] ?? '');
        $postSettings['inline_js'] = trim($_POST['inline_js'] ?? '');

        $postSettings['entry_template_enabled'] = !empty($_POST['entry_template_enabled']) ? 1 : 0;
        $postSettings['entry_template'] = trim($_POST['entry_template'] ?? '');

        return $postSettings;
    }

    protected function loadFragmentAssets($fragment) {
        if (!empty($fragment['css_files'])) {
            foreach ($fragment['css_files'] as $cssFile) {
                if (!empty($cssFile)) {
                    front_css($cssFile);
                }
            }
        }

        if (!empty($fragment['js_files'])) {
            foreach ($fragment['js_files'] as $jsFile) {
                if (!empty($jsFile)) {
                    front_js($jsFile);
                }
            }
        }

        if (!empty($fragment['inline_css'])) {
            front_inline_css($fragment['inline_css']);
        }

        if (!empty($fragment['inline_js'])) {
            front_inline_js($fragment['inline_js']);
        }
    }

    protected function notFound() {
        http_response_code(404);

        $currentTemplate = function_exists('get_current_template') ? get_current_template() : 'default';
        $template404 = TEMPLATES_PATH . '/' . $currentTemplate . '/404.php';

        if (!file_exists($template404)) {
            $template404 = TEMPLATES_PATH . '/404.php';
        }

        if (file_exists($template404)) {
            include $template404;
        } else {
            echo '404 - Page not found';
        }

        exit;
    }
}