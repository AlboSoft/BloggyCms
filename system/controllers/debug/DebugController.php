<?php

class DebugController extends Controller {

    private $debugModel;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_DEBUG_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => false,
        'description' => LANG_CONTROLLER_DEBUG_MANIFEST_DESCRIPTION
    ];

    public function __construct($db) {
        parent::__construct($db);
        $this->debugModel = new DebugModel($db);
    }

    private function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public function adminIndexAction() {
        $action = new \debug\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminGetLogsAction() {
        $action = new \debug\actions\AdminGetLogs($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminGetLogAction($id) {
        $action = new \debug\actions\AdminGetLog($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function adminDeleteAction($id) {
        $action = new \debug\actions\AdminDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function adminDeleteAllAction() {
        $action = new \debug\actions\AdminDeleteAll($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminMarkFixedAction($id) {
        $action = new \debug\actions\AdminMarkFixed($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function adminStatsAction() {
        $action = new \debug\actions\AdminStats($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminToggleAction() {
        $action = new \debug\actions\AdminToggle($this->db);
        $action->setController($this);
        return $action->execute();
    }
}