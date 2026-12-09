<?php

namespace users\actions;

abstract class UserAction {

    protected $db;
    protected $params;
    protected $controller;
    protected $userModel;
    protected $fieldModel;
    protected $postModel;
    protected $breadcrumbs;
    protected $pageTitle;

    public function __construct($db, $params = []) {
        $this->db = $db;
        $this->params = $params;
        $this->userModel = new \UserModel($db);
        $this->fieldModel = new \FieldModel($db);
        $this->postModel = new \PostModel($db);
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

    protected function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    protected function getBreadcrumbs() {
        return $this->breadcrumbs;
    }
}