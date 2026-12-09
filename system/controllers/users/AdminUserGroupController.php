<?php

class AdminUserGroupController extends Controller {

    private $userModel;

    public function __construct($db) {
        parent::__construct($db);
        $this->userModel = new UserModel($db);
    }

    public function indexAction() {
        $action = new \users\actions\groups\AdminGroupIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction() {
        $action = new \users\actions\groups\AdminGroupCreate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \users\actions\groups\AdminGroupEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \users\actions\groups\AdminGroupDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function permissionsAction($id) {
        $action = new \users\actions\groups\AdminGroupPermissions($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function manageUserGroupsAction($userId) {
        $action = new \users\actions\groups\AdminManageUserGroups($this->db, ['id' => $userId]);
        $action->setController($this);
        return $action->execute();
    }
}