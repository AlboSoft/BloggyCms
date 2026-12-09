<?php

class AdminMenuController extends Controller {

    private $menuModel;

    public function __construct($db) {
        parent::__construct($db);
        $this->menuModel = new MenuModel($db);

        if (!isset($_SESSION['user_id'])) {
            \Notification::error(LANG_CONTROLLER_ADMINMENU_AUTH_REQUIRED);
            $this->redirect(ADMIN_URL . '/login');
            return;
        }

        if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
            \Notification::error(LANG_CONTROLLER_ADMINMENU_ACCESS_DENIED);
            $this->redirect(BASE_URL);
            return;
        }
    }

    public function adminIndexAction() {
        $action = new \menu\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction() {
        $action = new \menu\actions\AdminCreate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \menu\actions\AdminEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function itemsAction($id) {
        $action = new \menu\actions\AdminItems($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function itemCreateAction($menuId) {
        $parentId = $_GET['parent_id'] ?? null;
        $action = new \menu\actions\AdminItemCreate($this->db, ['menuId' => $menuId, 'parent_id' => $parentId]);
        $action->setController($this);
        return $action->execute();
    }

    public function itemEditAction($id) {
        $action = new \menu\actions\AdminItemEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function itemDeleteAction($id) {
        $action = new \menu\actions\AdminItemDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function reorderAction() {
        $action = new \menu\actions\AdminReorder($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \menu\actions\AdminDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function getStructureAction($id) {
        $action = new \menu\actions\AdminGetStructure($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function previewAction($id) {
        $action = new \menu\actions\AdminPreview($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function getUserGroups() {
        $userModel = new UserModel($this->db);
        $groups = $userModel->getAllGroups();

        $groups[] = [
            'id' => 'guest',
            'name' => LANG_CONTROLLER_ADMINMENU_GROUP_GUEST,
            'description' => LANG_CONTROLLER_ADMINMENU_GROUP_GUEST_DESC
        ];

        return $groups;
    }
}