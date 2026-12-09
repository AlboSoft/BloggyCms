<?php

namespace notifications\actions;

class AdminBroadcast extends NotificationsAction {

    public function execute() {
        $this->addBreadcrumb(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_BREADCRUMB_DASHBOARD, ADMIN_URL);
        $this->addBreadcrumb(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_BREADCRUMB_NOTIFICATIONS, ADMIN_URL . '/notifications');
        $this->addBreadcrumb(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_BREADCRUMB_PAGE);
        $this->setPageTitle(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_PAGE_TITLE);

        $groups = [];

        try {
            $groups = $this->userModel->getAllGroups();
        } catch (\Throwable $e) {
            $groups = [];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost($groups);
            return;
        }

        $this->renderForm($groups);
    }

    private function handlePost($groups) {
        $title = trim((string)($_POST['title'] ?? ''));
        $message = $this->sanitizeMessage((string)($_POST['message'] ?? ''));
        $scope = ($_POST['recipients'] ?? 'all') === 'groups' ? 'groups' : 'all';
        $groupIds = $_POST['group_ids'] ?? [];

        if (!is_array($groupIds)) {
            $groupIds = [];
        }

        $formData = [
            'title' => $title,
            'message' => $message,
            'recipients' => $scope,
            'group_ids' => array_map('intval', $groupIds),
        ];

        if ($title === '') {
            \Notification::error(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_TITLE_REQUIRED);
            $this->renderForm($groups, $formData);
            return;
        }

        if (trim(strip_tags($message)) === '') {
            \Notification::error(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_MESSAGE_REQUIRED);
            $this->renderForm($groups, $formData);
            return;
        }

        if ($scope === 'groups' && empty($formData['group_ids'])) {
            \Notification::error(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_GROUPS_REQUIRED);
            $this->renderForm($groups, $formData);
            return;
        }

        $recipients = $this->notificationModel->getBroadcastRecipients($scope, $formData['group_ids'], true);

        if (empty($recipients)) {
            \Notification::error(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_NO_RECIPIENTS);
            $this->renderForm($groups, $formData);
            return;
        }

        $sent = $this->notificationModel->broadcast($title, $message, $recipients, (int)$this->getCurrentUserId());

        if ($sent > 0) {
            \Notification::success(sprintf(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_SUCCESS, $sent));
        } else {
            \Notification::error(LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_ERROR);
        }

        $this->redirect(ADMIN_URL . '/notifications/broadcast');
    }

    private function sanitizeMessage($html) {
        $html = trim($html);

        if ($html === '') {
            return '';
        }

        $allowed = '<b><strong><i><em><u><s><strike><del><br><p>';
        $clean = trim(strip_tags($html, $allowed));

        $clean = preg_replace('/<(b|strong|i|em|u|s|strike|del|br|p)\s[^>]*>/i', '<$1>', $clean);

        return trim($clean);
    }

    private function renderForm($groups, $formData = []) {
        $this->render('admin/notifications/broadcast', [
            'groups' => $groups,
            'formData' => $formData,
            'pageTitle' => LANG_ACTION_NOTIFICATIONS_ADMINBROADCAST_PAGE_TITLE
        ]);
    }
}
