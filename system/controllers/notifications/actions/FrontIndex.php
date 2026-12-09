<?php

namespace notifications\actions;

class FrontIndex extends NotificationsAction {

    const PER_PAGE = 20;

    public function execute() {
        $userId = (int)$this->getCurrentUserId();

        if ($userId <= 0) {
            $this->redirect(BASE_URL . '/login');
            return;
        }

        $type = (string)($_GET['type'] ?? 'all');
        if (!$this->isKnownType($type)) {
            $type = 'all';
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * self::PER_PAGE;

        try {
            $notifications = $this->notificationModel->getForUser($userId, self::PER_PAGE, $offset, $type);
            $total = (int)$this->notificationModel->countForUser($userId, $type);
            $unreadCount = (int)$this->notificationModel->getUnreadCount($userId);
        } catch (Throwable $e) {
            $this->renderFailure($e, $userId);
            return;
        }

        $notifications = is_array($notifications) ? $notifications : [];
        $totalPages = $total > 0 ? (int)ceil($total / self::PER_PAGE) : 0;

        $this->addBreadcrumb(LANG_ACTION_NOTIFICATIONS_FRONTINDEX_BREADCRUMB_HOME, BASE_URL);
        $this->addBreadcrumb(LANG_ACTION_NOTIFICATIONS_FRONTINDEX_BREADCRUMB_NOTIFICATIONS);
        $this->setPageTitle(LANG_ACTION_NOTIFICATIONS_FRONTINDEX_PAGE_TITLE);

        try {
            $this->render('front/notifications/index', [
                'notifications' => $notifications,
                'total' => $total,
                'totalPages' => $totalPages,
                'currentPage' => $page,
                'currentType' => $type,
                'unreadCount' => $unreadCount,
                'perPage' => self::PER_PAGE,
                'pageTitle' => LANG_ACTION_NOTIFICATIONS_FRONTINDEX_PAGE_TITLE
            ]);
        } catch (Throwable $e) {
            $this->renderFailure($e, $userId);
        }
    }

    private function renderFailure($e, $userId) {
        $message = $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine();
        error_log('[BloggyCMS Notifications] ' . $message);

        $logDir = defined('BASE_PATH') ? BASE_PATH . '/system/logs' : '';
        if ($logDir !== '' && is_dir($logDir) && is_writable($logDir)) {
            @file_put_contents(
                $logDir . '/notifications-errors.log',
                '[' . date('Y-m-d H:i:s') . '] user_id=' . (int)$userId . ' ' . $message . PHP_EOL,
                FILE_APPEND
            );
        }

        $isAdmin = !empty($_SESSION['is_admin']);
        if (!$isAdmin) {
            \Notification::error(LANG_ACTION_NOTIFICATIONS_FRONTINDEX_ERROR);
            $this->redirect(BASE_URL);
            return;
        }

        $this->setPageTitle(LANG_ACTION_NOTIFICATIONS_FRONTINDEX_PAGE_TITLE);
        $this->addBreadcrumb(LANG_ACTION_NOTIFICATIONS_FRONTINDEX_BREADCRUMB_HOME, BASE_URL);
        $this->addBreadcrumb(LANG_ACTION_NOTIFICATIONS_FRONTINDEX_BREADCRUMB_NOTIFICATIONS);

        try {
            $this->render('front/notifications/error', [
                'errorMessage' => $message,
                'pageTitle' => LANG_ACTION_NOTIFICATIONS_FRONTINDEX_PAGE_TITLE
            ]);
        } catch (Throwable $fatal) {
            error_log('[BloggyCMS Notifications] render failure: ' . $fatal->getMessage());
            http_response_code(500);
            echo 'Не удалось показать уведомления: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }

    private function isKnownType($type) {
        return in_array($type, [
            'all',
            'unread',
            'comment_pending',
            'comment_approved',
            'comment_rejected',
            'achievement_unlocked',
            'user_ban',
            'admin_broadcast',
        ], true);
    }
}
