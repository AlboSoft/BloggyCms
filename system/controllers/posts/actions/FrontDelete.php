<?php

namespace posts\actions;

class FrontDelete extends PostFrontAction {

    public function execute() {

        $this->checkAuthentication();

        $postId = (int)($this->params['id'] ?? 0);
        $post = $postId > 0 ? $this->postModel->getById($postId) : null;

        if (!$post) {
            \Notification::error(LANG_ACTION_POSTS_FRONT_ERROR_NOT_FOUND);
            $this->redirect(BASE_URL . '/post/my');
            return;
        }

        if (!class_exists('PostAuthoringHelper') || !\PostAuthoringHelper::canDeletePost($post)) {
            \Notification::error(LANG_ACTION_POSTS_FRONT_ERROR_DELETE_DENIED);
            $this->redirect(BASE_URL . '/post/my');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->validateCsrf()) {
            \Notification::error(LANG_ACTION_POSTS_FRONT_ERROR_CSRF);
            $this->redirect(BASE_URL . '/post/my');
            return;
        }

        try {
            $this->postModel->delete($postId);
            $this->redirectWithSuccess(LANG_ACTION_POSTS_FRONT_SUCCESS_DELETED, BASE_URL . '/post/my');
        } catch (\Exception $e) {
            $this->redirectWithError($e->getMessage(), BASE_URL . '/post/my');
        }
    }
}
