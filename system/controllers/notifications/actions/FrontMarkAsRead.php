<?php

namespace notifications\actions;

class FrontMarkAsRead extends NotificationsAction {

    public function execute() {
        $userId = (int)$this->getCurrentUserId();
        $id = (int)($this->params['id'] ?? 0);

        header('Content-Type: application/json; charset=UTF-8');

        if ($userId <= 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => LANG_ACTION_NOTIFICATIONS_FRONTMARKASREAD_AUTH_REQUIRED]);
            return;
        }

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => LANG_ACTION_NOTIFICATIONS_FRONTMARKASREAD_NO_ID]);
            return;
        }

        try {
            $this->notificationModel->markAsRead($id, $userId);

            echo json_encode([
                'success' => true,
                'unread_count' => (int)$this->notificationModel->getUnreadCount($userId)
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => LANG_ACTION_NOTIFICATIONS_FRONTMARKASREAD_ERROR]);
        }
    }
}
