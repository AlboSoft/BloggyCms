<?php

namespace notifications\actions;

class AdminMarkAllAsRead extends NotificationsAction {

    public function execute() {
        $isAjax = $this->isAjaxRequest();

        try {
            $userId = $this->getCurrentUserId();

            $this->checkUnreadNotificationsExist($userId, $isAjax);

            $result = $this->notificationModel->markAllAsRead($userId);

            $this->handleMarkAllResult($result, $isAjax);

        } catch (\Exception $e) {
            $this->handleMarkAllError($e, $isAjax);
        }

        if (!$isAjax) {
            $this->redirectToPreviousPage();
        }
    }

    private function checkUnreadNotificationsExist($userId, $isAjax) {
        $unreadCount = $this->notificationModel->getUnreadCount($userId);

        if ($unreadCount == 0) {
            if ($isAjax) {
                $this->sendJsonResponse(false, LANG_ACTION_NOTIFICATIONS_ADMINMARKALLASREAD_NO_UNREAD);
                exit;
            } else {
                \Notification::warning(LANG_ACTION_NOTIFICATIONS_ADMINMARKALLASREAD_NO_UNREAD);
                $this->redirect(ADMIN_URL . '/notifications');
                exit;
            }
        }
    }

    private function handleMarkAllResult($result, $isAjax) {
        if ($result) {
            if ($isAjax) {
                $this->sendJsonResponse(true, LANG_ACTION_NOTIFICATIONS_ADMINMARKALLASREAD_SUCCESS, [
                    'unread_count' => 0
                ]);
            } else {
                \Notification::success(LANG_ACTION_NOTIFICATIONS_ADMINMARKALLASREAD_SUCCESS);
            }
        } else {
            throw new \Exception(LANG_ACTION_NOTIFICATIONS_ADMINMARKALLASREAD_FAILED);
        }
    }

    private function handleMarkAllError($e, $isAjax) {
        $errorMessage = LANG_ACTION_NOTIFICATIONS_ADMINMARKALLASREAD_ERROR . $e->getMessage();

        if ($isAjax) {
            $this->sendJsonResponse(false, $errorMessage, [], 500);
        } else {
            \Notification::error($errorMessage);
        }
    }

    private function sendJsonResponse($success, $message, $extra = [], $httpCode = 200) {
        if (!$success && $httpCode === 200) {
            $httpCode = 400;
        }

        http_response_code($httpCode);
        header('Content-Type: application/json');
        echo json_encode(array_merge(
            [
                'success' => $success,
                'message' => $message
            ],
            $extra
        ));
    }

    private function redirectToPreviousPage() {
        $redirectUrl = $_SERVER['HTTP_REFERER'] ?? ADMIN_URL . '/notifications';
        $this->redirect($redirectUrl);
    }
}