<?php

namespace users\actions;

class AdminBan extends UserAction {

    public function execute() {
        $id = (int)($this->params['id'] ?? 0);

        if ($id <= 0) {
            \Notification::error(LANG_ACTION_USERS_ADMINBAN_NO_ID);
            $this->redirect(ADMIN_URL . '/users');
            return;
        }

        $user = $this->userModel->getById($id);

        if (!$user) {
            \Notification::error(LANG_ACTION_USERS_ADMINBAN_USER_NOT_FOUND);
            $this->redirect(ADMIN_URL . '/users');
            return;
        }

        $currentUserId = (int)$this->getCurrentUserId();

        $this->addBreadcrumb(LANG_ACTION_USERS_ADMINBAN_BREADCRUMB_DASHBOARD, ADMIN_URL);
        $this->addBreadcrumb(LANG_ACTION_USERS_ADMINBAN_BREADCRUMB_USERS, ADMIN_URL . '/users');
        $this->addBreadcrumb(LANG_ACTION_USERS_ADMINBAN_BREADCRUMB_PAGE);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost($user, $currentUserId);
            return;
        }

        $this->renderPage($user);
    }

    private function handlePost($user, $currentUserId) {
        $action = $_POST['ban_action'] ?? 'ban';

        if ($action === 'lift') {
            if (!class_exists('UserBanHelper') || !\UserBanHelper::lift((int)$user['id'], $currentUserId)) {
                \Notification::error(LANG_ACTION_USERS_ADMINBAN_LIFT_ERROR);
            } else {
                \Notification::success(LANG_ACTION_USERS_ADMINBAN_LIFT_SUCCESS);
            }

            $this->redirect(ADMIN_URL . '/users/ban/' . (int)$user['id']);
            return;
        }

        if ((int)$user['id'] === 1) {
            \Notification::error(LANG_ACTION_USERS_ADMINBAN_MAIN_ADMIN);
            $this->redirect(ADMIN_URL . '/users/ban/' . (int)$user['id']);
            return;
        }

        if ((int)$user['id'] === $currentUserId) {
            \Notification::error(LANG_ACTION_USERS_ADMINBAN_SELF);
            $this->redirect(ADMIN_URL . '/users/ban/' . (int)$user['id']);
            return;
        }

        if (!empty($user['is_admin'])) {
            \Notification::error(LANG_ACTION_USERS_ADMINBAN_ADMIN);
            $this->redirect(ADMIN_URL . '/users/ban/' . (int)$user['id']);
            return;
        }

        $reason = trim((string)($_POST['reason'] ?? ''));
        $duration = (string)($_POST['duration'] ?? 'forever');
        $customDate = trim((string)($_POST['expires_at'] ?? ''));
        $allowLogin = !empty($_POST['allow_login']);

        $formData = [
            'reason' => $reason,
            'duration' => $duration,
            'expires_at' => $customDate,
            'allow_login' => $allowLogin,
        ];

        if ($reason === '') {
            \Notification::error(LANG_ACTION_USERS_ADMINBAN_REASON_REQUIRED);
            $this->renderPage($user, $formData);
            return;
        }

        $expiresAt = $this->resolveExpiration($duration, $customDate);

        if ($expiresAt === false) {
            \Notification::error(LANG_ACTION_USERS_ADMINBAN_INVALID_DATE);
            $this->renderPage($user, $formData);
            return;
        }

        $result = \UserBanHelper::ban((int)$user['id'], $reason, $expiresAt, $currentUserId, $allowLogin);

        if (!empty($result[0])) {
            \Notification::success(LANG_ACTION_USERS_ADMINBAN_SUCCESS);
        } else {
            \Notification::error($result[1] ?? LANG_ACTION_USERS_ADMINBAN_ERROR);
        }

        $this->redirect(ADMIN_URL . '/users/ban/' . (int)$user['id']);
    }

    private function resolveExpiration($duration, $customDate) {
        $map = [
            '1d' => '+1 day',
            '7d' => '+7 days',
            '30d' => '+30 days',
        ];

        if (isset($map[$duration])) {
            return date('Y-m-d H:i:s', strtotime($map[$duration]));
        }

        if ($duration === 'custom') {
            if ($customDate === '') {
                return false;
            }

            $timestamp = strtotime(str_replace('T', ' ', $customDate));

            if ($timestamp === false || $timestamp <= time()) {
                return false;
            }

            return date('Y-m-d H:i:s', $timestamp);
        }

        return null;
    }

    private function renderPage($user, $formData = []) {
        $activeBan = class_exists('UserBanHelper') ? \UserBanHelper::getActiveBan((int)$user['id']) : null;
        $history = class_exists('UserBanHelper') ? \UserBanHelper::getHistory((int)$user['id']) : [];

        $this->render('admin/users/ban', [
            'user' => $user,
            'activeBan' => $activeBan,
            'banHistory' => $history,
            'formData' => $formData,
            'isMainAdmin' => (int)$user['id'] === 1,
            'isSelf' => (int)$user['id'] === (int)$this->getCurrentUserId(),
            'isAdminTarget' => !empty($user['is_admin']),
            'pageTitle' => LANG_ACTION_USERS_ADMINBAN_PAGE_TITLE
        ]);
    }
}
