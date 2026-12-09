<?php

class AdminSearchController extends Controller {

    private $searchModel;

    public function __construct($db) {
        parent::__construct($db);
        $this->searchModel = new SearchModel($db);

        if (!isset($_SESSION['user_id'])) {
            Notification::error(LANG_CONTROLLER_ADMINSEARCH_AUTH_REQUIRED);
            $this->redirect(ADMIN_URL . '/login');
            exit;
        }
    }

    public function adminIndexAction() {
        $action = new \search\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \search\actions\AdminDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function clearAction() {
        $action = new \search\actions\AdminClear($this->db);
        $action->setController($this);
        return $action->execute();
    }
}