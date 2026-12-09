<?php

namespace profile\actions;

abstract class ProfileAction {

    protected $db;
    protected $params;
    protected $controller;
    protected $userModel;
    protected $postModel;
    protected $fieldModel;
    protected $breadcrumbs;
    protected $pageTitle;

    public function __construct($db, $params = []) {
        $this->db = $db;
        $this->params = $params;
        $this->userModel = new \UserModel($this->db);
        $this->postModel = new \PostModel($this->db);
        $this->fieldModel = new \FieldModel($this->db);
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

    protected function prependBreadcrumb($title, $url = null) {
        $this->breadcrumbs->prepend($title, $url);
        return $this;
    }

    protected function clearBreadcrumbs() {
        $this->breadcrumbs->clear();
        return $this;
    }

    protected function setPageTitle($title) {
        $this->pageTitle = $title;
        return $this;
    }

    protected function render($template, $data = [], $statusCode = 200) {
        if (!$this->controller) {
            throw new \Exception('Controller not set for Action');
        }

        if ($statusCode !== 200) {
            http_response_code($statusCode);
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

    protected function checkAuthentication() {
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
            $this->redirect('/login');
            exit;
        }
        return true;
    }

    protected function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function validateCsrfToken($token = null) {
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? '';
        }

        return $this->validateApiCsrfToken($token);
    }

    protected function validateApiCsrfToken($token = null) {
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }

        return hash_equals((string)$_SESSION['csrf_token'], (string)$token);
    }

    protected function getBreadcrumbs() {
        return $this->breadcrumbs;
    }

    protected function redirectWithError($message, $path) {
        $_SESSION['error_message'] = $message;
        $this->redirect($path);
        exit;
    }

    protected function redirectWithSuccess($path) {
        $_SESSION['success_message'] = LANG_ACTION_PROFILE_BASE_SUCCESS_MESSAGE;
        $this->redirect($path);
        exit;
    }
}