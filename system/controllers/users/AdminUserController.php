<?php

class AdminUserController extends Controller {

    private $userModel;
    private $fieldModel;

    public function __construct($db) {
        parent::__construct($db);
        $this->userModel = new UserModel($db);
        $this->fieldModel = new FieldModel($db);
    }

    public function adminIndexAction() {
        $action = new \users\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction() {
        $action = new \users\actions\AdminCreate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \users\actions\AdminEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \users\actions\AdminDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function banAction($id) {
        $action = new \users\actions\AdminBan($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function toggleStatusAction($id) {
        $action = new \users\actions\AdminToggleStatus($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }
}