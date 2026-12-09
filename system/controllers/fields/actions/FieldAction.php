<?php

namespace fields\actions;

abstract class FieldAction {

    protected $db;
    protected $params;
    protected $controller;
    protected $fieldModel;
    protected $breadcrumbs;
    protected $pageTitle;

    public function __construct($db, $params = []) {
        $this->db = $db;
        $this->params = $params;
        $this->fieldModel = new \FieldModel($db);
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

    protected function getFieldTypeName($type) {
        $types = [
            'text' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_TEXT,
            'textarea' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_TEXTAREA,
            'number' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_NUMBER,
            'select' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_SELECT,
            'checkbox' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_CHECKBOX,
            'file' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_FILE,
            'date' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_DATE,
            'color' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_COLOR,
            'email' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_EMAIL,
            'url' => LANG_ACTION_FIELDS_FIELDACTION_TYPE_URL
        ];
        return $types[$type] ?? $type;
    }

    protected function getEntityName($entityType, $forBreadcrumbs = false) {
        $names = [
            'post' => ['default' => LANG_ACTION_FIELDS_FIELDACTION_ENTITY_POST_DEFAULT, 'breadcrumbs' => LANG_ACTION_FIELDS_FIELDACTION_ENTITY_POST_BREADCRUMBS],
            'page' => ['default' => LANG_ACTION_FIELDS_FIELDACTION_ENTITY_PAGE_DEFAULT, 'breadcrumbs' => LANG_ACTION_FIELDS_FIELDACTION_ENTITY_PAGE_BREADCRUMBS],
            'category' => ['default' => LANG_ACTION_FIELDS_FIELDACTION_ENTITY_CATEGORY_DEFAULT, 'breadcrumbs' => LANG_ACTION_FIELDS_FIELDACTION_ENTITY_CATEGORY_BREADCRUMBS],
            'user' => ['default' => LANG_ACTION_FIELDS_FIELDACTION_ENTITY_USER_DEFAULT, 'breadcrumbs' => LANG_ACTION_FIELDS_FIELDACTION_ENTITY_USER_BREADCRUMBS]
        ];

        if (isset($names[$entityType])) {
            return $forBreadcrumbs ? $names[$entityType]['breadcrumbs'] : $names[$entityType]['default'];
        }

        return $entityType;
    }

    protected function getBreadcrumbs() {
        return $this->breadcrumbs;
    }
}