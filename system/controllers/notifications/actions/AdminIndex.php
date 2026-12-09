<?php

namespace notifications\actions;

class AdminIndex extends NotificationsAction {

    public function execute() {
        try {
            $this->addBreadcrumb(LANG_ACTION_NOTIFICATIONS_ADMININDEX_BREADCRUMB_DASHBOARD, ADMIN_URL);
            $this->addBreadcrumb(LANG_ACTION_NOTIFICATIONS_ADMININDEX_BREADCRUMB_NOTIFICATIONS);

            $userId = $this->getCurrentUserId();

            $stats = $this->notificationModel->getStats($userId);

            $viewData = $this->prepareViewData($userId, $stats);

            $this->render('admin/notifications/index', $viewData);

        } catch (\Exception $e) {
            $this->handleError($e);
        }
    }

    private function prepareViewData($userId, $stats) {
        return [
            'stats' => $stats,
            'notificationModel' => $this->notificationModel,
            'userModel' => $this->userModel,
            'currentUserId' => $userId,
            'pageTitle' => LANG_ACTION_NOTIFICATIONS_ADMININDEX_PAGE_TITLE
        ];
    }

    private function handleError($e) {
        \Notification::error(LANG_ACTION_NOTIFICATIONS_ADMININDEX_ERROR . $e->getMessage());

        $this->redirect(ADMIN_URL);
    }
}