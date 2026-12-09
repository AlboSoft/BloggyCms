<?php

namespace notifications\actions;

class AdminMarkAsRead extends NotificationsAction {

    public function execute() {
        $id = $this->params['id'] ?? null;
        $isAjax = $this->isAjaxRequest();

        if (!$id) {
            $this->sendError(LANG_ACTION_NOTIFICATIONS_ADMINMARKASREAD_ID_NOT_SPECIFIED, $isAjax);
            return;
        }

        try {
            $userId = $this->getCurrentUserId();

            $result = $this->markNotificationAsRead($id, $userId);

            $unreadCount = $this->notificationModel->getUnreadCount($userId);

            $this->handleSuccessResult($result, $unreadCount, $isAjax);

        } catch (\Exception $e) {
            $this->sendError(LANG_ACTION_NOTIFICATIONS_ADMINMARKASREAD_ERROR . $e->getMessage(), $isAjax);
        }
    }

    private function markNotificationAsRead($id, $userId) {
        $result = $this->notificationModel->markAsRead($id, $userId);

        if (!$result || $result->rowCount() === 0) {
            throw new \Exception(LANG_ACTION_NOTIFICATIONS_ADMINMARKASREAD_NOT_FOUND);
        }

        return $result;
    }

    private function handleSuccessResult($result, $unreadCount, $isAjax) {
        if ($isAjax) {
            $this->sendJsonResponse(true, LANG_ACTION_NOTIFICATIONS_ADMINMARKASREAD_SUCCESS, [
                'unread_count' => $unreadCount
            ]);
        } else {
            \Notification::success(LANG_ACTION_NOTIFICATIONS_ADMINMARKASREAD_SUCCESS);
            $this->redirectToPreviousPage();
        }
    }

    private function sendJsonResponse($success, $message, $extra = []) {
        header('Content-Type: application/json');
        echo json_encode(array_merge(
            [
                'success' => $success,
                'message' => $message
            ],
            $extra
        ));
    }

    private function sendError($message, $isAjax) {
        if ($isAjax) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $message
            ]);
        } else {
            \Notification::error($message);
            $this->redirectToPreviousPage();
        }
    }

    private function redirectToPreviousPage() {
        $redirectUrl = $_SERVER['HTTP_REFERER'] ?? ADMIN_URL . '/notifications';
        $this->redirect($redirectUrl);
    }
}