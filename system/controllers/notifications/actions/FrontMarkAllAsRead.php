<?php

namespace notifications\actions;

class FrontMarkAllAsRead extends NotificationsAction {

    public function execute() {
        $userId = (int)$this->getCurrentUserId();

        header('Content-Type: application/json; charset=UTF-8');

        if ($userId <= 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => LANG_ACTION_NOTIFICATIONS_FRONTMARKALLASREAD_AUTH_REQUIRED]);
            return;
        }

        try {
            $this->notificationModel->markAllAsRead($userId);

            echo json_encode([
                'success' => true,
                'unread_count' => 0
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => LANG_ACTION_NOTIFICATIONS_FRONTMARKALLASREAD_ERROR]);
        }
    }
}
