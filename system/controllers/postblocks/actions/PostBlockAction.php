<?php

namespace postblocks\actions;

abstract class PostBlockAction {

    protected $db;
    protected $params;
    protected $controller;
    protected $postBlockManager;
    protected $postBlockModel;
    protected $systemName;
    protected $breadcrumbs;
    protected $pageTitle;

    public function __construct($db, $params = []) {
        $this->db = $db;
        $this->params = $params;
        $this->postBlockManager = new \PostBlockManager($db);
        $this->postBlockModel = new \PostBlockModel($db);
        $this->breadcrumbs = new \BreadcrumbsManager($db);
        $this->pageTitle = '';
        \BreadcrumbsHelper::setManager($this->breadcrumbs);

        $this->guardFrontAccess();
    }

    private function guardFrontAccess() {
        $uri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

        if ($uri === '' || strpos($uri, '/post-blocks/') === false || strpos($uri, '/admin/post-blocks/') !== false) {
            return;
        }

        if (class_exists('PostAuthoringHelper') && \PostAuthoringHelper::canCreatePosts()) {
            return;
        }

        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
        }

        $message = defined('LANG_ACTION_POSTS_FRONT_NO_CREATE_PERMISSION')
            ? LANG_ACTION_POSTS_FRONT_NO_CREATE_PERMISSION
            : 'Access denied';

        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function setController($controller) {
        $this->controller = $controller;
    }

    public function setSystemName($systemName) {
        $this->systemName = $systemName;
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
        if ($this->controller) {
            if (!isset($data['breadcrumbs'])) {
                $data['breadcrumbs'] = $this->breadcrumbs;
            }
            if (!isset($data['title']) && $this->pageTitle) {
                $data['title'] = $this->pageTitle;
            }
            $this->controller->render($template, $data);
        } else {
            throw new \Exception('Controller not set for Action');
        }
    }

    protected function redirect($url) {
        if ($this->controller) {
            $this->controller->redirect($url);
        } else {
            header('Location: ' . $url);
            exit;
        }
    }

    protected function jsonResponse($data) {
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function getBreadcrumbs() {
        return $this->breadcrumbs;
    }
}