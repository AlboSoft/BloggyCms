<?php

namespace posts\actions;

class FrontEdit extends PostFrontAction {

    public function execute() {

        $userId = $this->checkAuthentication();

        $postId = (int)($this->params['id'] ?? 0);
        $post = $postId > 0 ? $this->postModel->getById($postId) : null;

        if (!$post) {
            \Notification::error(LANG_ACTION_POSTS_FRONT_ERROR_NOT_FOUND);
            $this->redirect(BASE_URL . '/post/my');
            return;
        }

        if (!class_exists('PostAuthoringHelper') || !\PostAuthoringHelper::canEditPost($post)) {
            \Notification::error(LANG_ACTION_POSTS_FRONT_ERROR_EDIT_DENIED);
            $this->redirect(BASE_URL . '/post/my');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleSubmit($post, $userId);
            return;
        }

        $this->renderForm($post);
    }

    private function renderForm($post) {
        $this->addBreadcrumb(LANG_ACTION_POSTS_FRONT_BREADCRUMB_HOME, BASE_URL);
        $this->addBreadcrumb(LANG_ACTION_POSTS_FRONT_BREADCRUMB_MY, BASE_URL . '/post/my');
        $this->addBreadcrumb(LANG_ACTION_POSTS_FRONT_EDIT_TITLE);
        $this->setPageTitle(LANG_ACTION_POSTS_FRONT_EDIT_TITLE);

        $data = $this->buildFormData($post);
        $data['title'] = LANG_ACTION_POSTS_FRONT_EDIT_TITLE;

        $this->render('front/posts/form', $data);
    }

    private function handleSubmit($post, $userId) {
        $editUrl = BASE_URL . '/post/edit/' . (int)$post['id'];

        if (!$this->validateCsrf()) {
            $this->redirectWithError(LANG_ACTION_POSTS_FRONT_ERROR_CSRF, $editUrl);
            return;
        }

        try {
            $title = trim((string)($_POST['title'] ?? ''));

            if ($title === '') {
                throw new \Exception(LANG_ACTION_POSTS_FRONT_ERROR_TITLE_REQUIRED);
            }

            $blocks = $this->getSubmittedBlocks();
            $this->validateFrontBlocks($blocks);

            $categoryId = $this->resolveCategoryId($_POST['category_id'] ?? $post['category_id']);

            $newStatus = $this->resolveStatus($post);

            $updateData = [
                'title' => $title,
                'short_description' => trim((string)($_POST['short_description'] ?? '')) ?: null,
                'category_id' => $categoryId,
                'status' => $newStatus,
                'password_protected' => !empty($_POST['password_protected']) ? 1 : 0,
                'password' => !empty($_POST['password_protected']) ? trim((string)($_POST['password'] ?? '')) : null,
                'is_adult' => !empty($_POST['is_adult']) ? 1 : 0,
            ];

            $featuredImage = $this->processFeaturedImage();
            if ($featuredImage !== null) {
                $updateData['featured_image'] = $featuredImage;
            }

            $this->postModel->update((int)$post['id'], $updateData);
            $this->processPostBlocks((int)$post['id'], $blocks);
            $this->savePostTags((int)$post['id']);
            $this->savePostCustomFields((int)$post['id']);

            $this->handleStatusNotifications($post, $newStatus);

            $message = $newStatus === 'pending'
                ? LANG_ACTION_POSTS_FRONT_SUCCESS_PENDING
                : ($newStatus === 'published' ? LANG_ACTION_POSTS_FRONT_SUCCESS_UPDATED : LANG_ACTION_POSTS_FRONT_SUCCESS_DRAFT);

            $this->redirectWithSuccess($message, BASE_URL . '/post/my');

        } catch (\Exception $e) {
            \Notification::error($e->getMessage());
            $this->renderForm(array_merge($post, $_POST));
        }
    }

    private function resolveStatus($post) {
        $current = $post['status'] ?? 'draft';
        $action = $_POST['status_action'] ?? 'save';

        $canPublish = class_exists('PostAuthoringHelper') && \PostAuthoringHelper::canPublishWithoutModeration();

        if ($action === 'draft') {
            return in_array($current, ['draft', 'rejected'], true) ? 'draft' : $current;
        }

        if ($canPublish) {
            return 'published';
        }

        return 'pending';
    }

    private function getSubmittedBlocks() {
        if (empty($_POST['post_blocks'])) {
            return [];
        }

        $decoded = json_decode($_POST['post_blocks'], true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new \Exception(LANG_ACTION_POSTS_BLOCKS_INVALID);
        }

        return $decoded;
    }

    private function handleStatusNotifications($oldPost, $newStatus) {
        if (!class_exists('NotificationModel')) {
            return;
        }

        try {
            $model = new \NotificationModel($this->db);

            if ($newStatus === 'pending' && ($oldPost['status'] ?? '') !== 'pending') {
                $model->notifyPostPending((int)$oldPost['id']);
                $model->notifyAdminsPostPending((int)$oldPost['id']);
            }
        } catch (\Throwable $e) {

        }
    }
}
