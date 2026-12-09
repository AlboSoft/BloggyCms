<?php

class AdminPageController extends Controller {

    public function getSystemName() {
        return 'pages';
    }

    public function adminIndexAction() {
        $action = new \pages\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction() {
        $action = new \pages\actions\AdminCreate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id = null) {
        $action = new \pages\actions\AdminEdit($this->db);
        $action->setController($this);
        $action->setId($id);
        return $action->execute();
    }

    public function deleteAction($id = null) {
        $action = new \pages\actions\AdminDelete($this->db);
        $action->setController($this);
        $action->setId($id);
        return $action->execute();
    }

    public function uploadImageAction() {
        $action = new \pages\actions\AdminUploadImage($this->db);
        $action->setController($this);
        return $action->execute();
    }
}