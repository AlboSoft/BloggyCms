<?php

namespace auth\actions;

class Logout extends AuthAction {

    public function execute() {
        $userId = (int)($_SESSION['user_id'] ?? 0);

        if ($userId && class_exists('\\SessionTracker')) {
            try {
                \SessionTracker::terminateCurrent(\Database::getInstance(), $userId);
            } catch (\Throwable $e) {

            }
        }

        session_unset();
        session_destroy();

        \Notification::success(LANG_ACTION_AUTH_LOGOUT_SUCCESS);
        $this->redirect(BASE_URL);
    }
}