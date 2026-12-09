<?php

namespace users\actions\achievements;

class AdminAchievementUnassign extends AdminAchievementAction {

    public function execute() {
        try {

            $userId = $this->params['user_id'] ?? null;
            $achievementId = $this->params['achievement_id'] ?? null;

            if (!$userId || !$achievementId) {
                throw new \Exception(LANG_ACTION_USERS_ADMINACHIEVEMENTUNASSIGN_MISSING_IDS);
            }

            $user = $this->userModel->getById($userId);
            if (!$user) {
                throw new \Exception(LANG_ACTION_USERS_ADMINACHIEVEMENTUNASSIGN_USER_NOT_FOUND);
            }

            $achievement = $this->userModel->getAchievementById($achievementId);
            if (!$achievement) {
                throw new \Exception(LANG_ACTION_USERS_ADMINACHIEVEMENTUNASSIGN_ACHIEVEMENT_NOT_FOUND);
            }

            $this->userModel->removeAchievementFromUser($userId, $achievementId);

            if ($this->isAjaxRequest()) {
                $this->sendJsonResponse(true, LANG_ACTION_USERS_ADMINACHIEVEMENTUNASSIGN_SUCCESS);
                return;
            }

            \Notification::success(LANG_ACTION_USERS_ADMINACHIEVEMENTUNASSIGN_SUCCESS);

        } catch (\Exception $e) {
            if ($this->isAjaxRequest()) {
                $this->sendJsonResponse(false, $e->getMessage());
                return;
            }
            \Notification::error($e->getMessage());
        }

        $this->redirect(ADMIN_URL . '/users/edit/' . $userId);
    }

    private function sendJsonResponse($success, $message) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $message
        ]);
        exit;
    }

    private function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

}