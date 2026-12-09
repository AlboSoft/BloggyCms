<?php

namespace comments\actions;

class AdminEdit extends CommentAction {

    public function execute() {
        $id = $this->params['id'] ?? null;

        if (!$id) {
            \Notification::error(LANG_ACTION_COMMENTS_ADMINEDIT_ID_NOT_SPECIFIED);
            $this->redirect(ADMIN_URL . '/comments');
            return;
        }

        try {
            $comment = $this->commentModel->getCommentById($id);

            if (!$comment) {
                \Notification::error(LANG_ACTION_COMMENTS_ADMINEDIT_NOT_FOUND);
                $this->redirect(ADMIN_URL . '/comments');
                return;
            }

            $this->addBreadcrumb(LANG_ACTION_COMMENTS_ADMINEDIT_BREADCRUMB_DASHBOARD, ADMIN_URL);
            $this->addBreadcrumb(LANG_ACTION_COMMENTS_ADMINEDIT_BREADCRUMB_COMMENTS, ADMIN_URL . '/comments');
            $this->addBreadcrumb(LANG_ACTION_COMMENTS_ADMINEDIT_BREADCRUMB_EDIT . $id);

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $data = [
                    'content' => $_POST['content'] ?? '',
                    'status' => $_POST['status'] ?? 'pending'
                ];

                $this->commentModel->updateComment($id, $data);

                if (!empty($comment['user_id']) && class_exists('NotificationModel')) {
                    try {
                        $authorNotifier = new \NotificationModel($this->db);
                        if ($data['status'] === 'approved' && $comment['status'] !== 'approved') {
                            $authorNotifier->notifyCommentApproved($id);
                        } elseif ($data['status'] === 'spam' && $comment['status'] !== 'spam') {
                            $authorNotifier->notifyCommentRejected($id);
                        }
                    } catch (\Throwable $e) {}
                }

                \Notification::success(LANG_ACTION_COMMENTS_ADMINEDIT_SUCCESS);

                $this->redirect(ADMIN_URL . '/comments');
                return;
            }

            $this->render('admin/comments/edit', [
                'comment' => $comment,
                'pageTitle' => LANG_ACTION_COMMENTS_ADMINEDIT_PAGE_TITLE
            ]);

        } catch (\Exception $e) {
            \Notification::error(LANG_ACTION_COMMENTS_ADMINEDIT_ERROR);
            $this->redirect(ADMIN_URL . '/comments');
        }
    }

}