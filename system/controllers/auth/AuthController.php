<?php

class AuthController extends Controller {

    private $userModel;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_AUTH_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => true,
        'description' => LANG_CONTROLLER_AUTH_MANIFEST_DESCRIPTION
    ];

    public function __construct($db) {
        parent::__construct($db);
        $this->userModel = new UserModel($db);
    }

    public function loginAction() {
        $action = new \auth\actions\Login($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function registerAction() {
        $action = new \auth\actions\Register($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function logoutAction() {
        $action = new \auth\actions\Logout($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminLoginAction() {
        $action = new \auth\actions\AdminLogin($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function forgotPasswordAction() {
        $action = new \auth\actions\ForgotPassword($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function resetPasswordAction() {
        $action = new \auth\actions\ResetPassword($this->db);
        $action->setController($this);
        return $action->execute();
    }
}