<?php

namespace notifications\actions;

class AdminClear extends NotificationsAction {

    public function execute() {
        $isAjax = $this->isAjaxRequest();

        try {
            $userId = $this->getCurrentUserId();

            $this->checkReadNotificationsExist($userId, $isAjax);

            $result = $this->notificationModel->clearRead($userId);

            $this->handleClearResult($result, $isAjax);

        } catch (\Exception $e) {
            $this->handleClearError($e, $isAjax);
        }

        if (!$isAjax) {
            $this->redirect(ADMIN_URL . '/notifications');
        }
    }

    private function checkReadNotificationsExist($userId, $isAjax) {
        $stats = $this->notificationModel->getStats($userId);

        if ($stats['read_count'] == 0) {
            if ($isAjax) {
                $this->sendJsonResponse(false, LANG_ACTION_NOTIFICATIONS_ADMINCLEAR_NO_READ);
                exit;
            } else {
                \Notification::warning(LANG_ACTION_NOTIFICATIONS_ADMINCLEAR_NO_READ);
                $this->redirect(ADMIN_URL . '/notifications');
                exit;
            }
        }
    }

    private function handleClearResult($result, $isAjax) {
        if ($result) {
            if ($isAjax) {
                $this->sendJsonResponse(true, LANG_ACTION_NOTIFICATIONS_ADMINCLEAR_SUCCESS);
            } else {
                \Notification::success(LANG_ACTION_NOTIFICATIONS_ADMINCLEAR_SUCCESS);
            }
        } else {
            throw new \Exception(LANG_ACTION_NOTIFICATIONS_ADMINCLEAR_FAILED);
        }
    }

    private function handleClearError($e, $isAjax) {
        $errorMessage = LANG_ACTION_NOTIFICATIONS_ADMINCLEAR_ERROR . $e->getMessage();

        if ($isAjax) {
            $this->sendJsonResponse(false, $errorMessage, 500);
        } else {
            \Notification::error($errorMessage);
        }
    }

    private function sendJsonResponse($success, $message, $httpCode = 200) {
        if (!$success && $httpCode === 200) {
            $httpCode = 400;
        }

        http_response_code($httpCode);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $message
        ]);
    }
}