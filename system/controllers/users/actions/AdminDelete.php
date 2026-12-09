<?php

namespace users\actions;

class AdminDelete extends UserAction {

    public function execute() {
        $id = $this->params['id'] ?? null;

        if (!$id) {
            \Notification::error(LANG_ACTION_USERS_ADMINDELETE_NO_ID);
            $this->redirect(ADMIN_URL . '/users');
            return;
        }

        if ($id == 1) {
            \Notification::error(LANG_ACTION_USERS_ADMINDELETE_CANNOT_DELETE_MAIN_ADMIN);
            $this->redirect(ADMIN_URL . '/users');
            return;
        }

        try {
            if ($id == $this->getCurrentUserId()) {
                \Notification::error(LANG_ACTION_USERS_ADMINDELETE_CANNOT_DELETE_SELF);
                $this->redirect(ADMIN_URL . '/users');
                return;
            }

            $user = $this->userModel->getById($id);

            if (!$user) {
                \Notification::error(LANG_ACTION_USERS_ADMINDELETE_USER_NOT_FOUND);
                $this->redirect(ADMIN_URL . '/users');
                return;
            }

            if ($user['is_admin'] == 1) {
                $adminsCount = $this->userModel->db->fetch("SELECT COUNT(*) as count FROM users WHERE is_admin = 1");
                if ($adminsCount['count'] <= 1) {
                    \Notification::error(LANG_ACTION_USERS_ADMINDELETE_LAST_ADMIN);
                    $this->redirect(ADMIN_URL . '/users');
                    return;
                }
            }

            $this->deleteUserAvatar($user);

            $this->userModel->delete($id);

            \Notification::success(LANG_ACTION_USERS_ADMINDELETE_SUCCESS);

        } catch (\Exception $e) {
            \Notification::error(sprintf(LANG_ACTION_USERS_ADMINDELETE_ERROR, $e->getMessage()));
        }

        $this->redirect(ADMIN_URL . '/users');
    }

    protected function deleteUserAvatar($user) {
        if (!empty($user['avatar']) && $user['avatar'] !== 'default.jpg') {
            $filePath = UPLOADS_PATH . '/avatars/' . $user['avatar'];
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }
    }
}