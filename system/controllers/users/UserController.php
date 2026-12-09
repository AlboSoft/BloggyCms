<?php

class UserController extends Controller {

    private $userModel;
    private $fieldModel;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_USERS_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => true,
        'description' => LANG_CONTROLLER_USERS_MANIFEST_DESCRIPTION
    ];

    public function __construct($db) {
        parent::__construct($db);
        $this->userModel = new UserModel($db);
        $this->fieldModel = new FieldModel($db);
    }

    public function getSystemName() {
        return 'users';
    }

    public function indexAction() {
        $action = new \users\actions\FrontIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function showAction($username) {
        $action = new \users\actions\FrontShow($this->db, ['username' => $username]);
        $action->setController($this);
        return $action->execute();
    }

    public function achievementsAction() {
        $action = new \users\actions\achievements\FrontIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function achievementAction($id) {
        $action = new \users\actions\achievements\FrontShow($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }
}