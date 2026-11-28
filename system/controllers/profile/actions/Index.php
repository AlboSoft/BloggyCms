<?php

namespace profile\actions;

/**
* Действие отображения профиля текущего авторизованного пользователя
* @package profile\actions
*/
class Index extends ProfileAction {

    /**
    * Метод выполнения отображения личного профиля
    * @return void
    */
    public function execute() {
        $this->checkAuthentication();

        $user = $this->userModel->getById($_SESSION['user_id'] ?? 0);
        if (!$user || empty($user['username'])) {
            unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['is_admin'], $_SESSION['user_avatar']);
            $this->redirect(BASE_URL . '/login');
            return;
        }

        $showAction = new Show($this->db, ['username' => $user['username']]);
        $showAction->setController($this->controller);
        $showAction->setUsername($user['username']);
        $showAction->execute();
    }
}