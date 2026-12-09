<?php

namespace posts\actions;

class Moderate extends PostAction {

    public function execute() {

        $postId = (int)($this->params['id'] ?? 0);
        $post = $postId > 0 ? $this->postModel->getById($postId) : null;

        $redirect = ADMIN_URL . '/posts';

        if (!$post) {
            \Notification::error(LANG_ACTION_POSTS_MODERATE_NOT_FOUND);
            $this->redirect($redirect);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect($redirect);
            return;
        }

        $action = (string)($_POST['moderation_action'] ?? '');
        $reason = trim((string)($_POST['reason'] ?? ''));
        $adminId = (int)($_SESSION['user_id'] ?? 0) ?: null;

        try {
            if ($action === 'approve') {
                $this->postModel->moderate($postId, 'published', null, $adminId);
                $this->notifyAuthor($postId, 'published', null);
                \Notification::success(LANG_ACTION_POSTS_MODERATE_APPROVED);
                $redirect = ADMIN_URL . '/posts?status=pending';
            } elseif ($action === 'reject') {
                if ($reason === '') {
                    throw new \Exception(LANG_ACTION_POSTS_MODERATE_REASON_REQUIRED);
                }

                $this->postModel->moderate($postId, 'rejected', $reason, $adminId);
                $this->notifyAuthor($postId, 'rejected', $reason);
                \Notification::success(LANG_ACTION_POSTS_MODERATE_REJECTED);
                $redirect = ADMIN_URL . '/posts?status=pending';
            } else {
                throw new \Exception(LANG_ACTION_POSTS_MODERATE_INVALID_ACTION);
            }

        } catch (\Exception $e) {
            \Notification::error($e->getMessage());
            $redirect = ADMIN_URL . '/posts?status=pending';
        }

        $this->redirect($redirect);
    }

    private function notifyAuthor($postId, $status, $reason) {
        if (!class_exists('NotificationModel')) {
            return;
        }

        try {
            (new \NotificationModel($this->db))->notifyPostModerated($postId, $status, $reason);
        } catch (\Throwable $e) {

        }
    }
}
