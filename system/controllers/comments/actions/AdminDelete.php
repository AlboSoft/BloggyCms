<?php

namespace comments\actions;

class AdminDelete extends CommentAction {

    public function execute() {

        $id = $this->params['id'] ?? null;

        if (!$id) {
            \Notification::error(LANG_ACTION_COMMENTS_ADMINDELETE_ID_NOT_SPECIFIED);
            $this->redirect(ADMIN_URL . '/comments');
            return;
        }

        try {
            $comment = $this->commentModel->getCommentById($id);

            if ($comment && !empty($comment['user_id']) && $comment['status'] !== 'approved' && class_exists('NotificationModel')) {
                try {
                    (new \NotificationModel($this->db))->notifyCommentRejected($id);
                } catch (\Throwable $e) {}
            }

            $this->commentModel->deleteComment($id);
            \Notification::success(LANG_ACTION_COMMENTS_ADMINDELETE_SUCCESS);

        } catch (\Exception $e) {
            \Notification::error(LANG_ACTION_COMMENTS_ADMINDELETE_ERROR);
        }

        $this->redirect(ADMIN_URL . '/comments');
    }
}