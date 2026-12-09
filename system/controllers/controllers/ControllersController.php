<?php

class ControllersController extends Controller {

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_CONTROLLERS_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => false,
        'description' => LANG_CONTROLLER_CONTROLLERS_MANIFEST_DESCRIPTION
    ];

    public function __construct($db) {
        parent::__construct($db);
    }

    private function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public function adminIndexAction() {
        $this->pageTitle = LANG_CONTROLLER_CONTROLLERS_MANIFEST_NAME;
        $action = new \controllers\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function toggleAction() {
        $action = new \controllers\actions\AdminToggle($this->db);
        $action->setController($this);
        return $action->execute();
    }

}