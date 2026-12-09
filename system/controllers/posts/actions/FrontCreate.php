<?php

namespace posts\actions;

class FrontCreate extends PostFrontAction {

    public function execute() {

        $userId = $this->checkAuthentication();

        if (!$this->requireCreatePermission()) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleSubmit($userId);
            return;
        }

        $this->renderForm();
    }

    private function renderForm($post = null) {
        $this->addBreadcrumb(LANG_ACTION_POSTS_FRONT_BREADCRUMB_HOME, BASE_URL);
        $this->addBreadcrumb(LANG_ACTION_POSTS_FRONT_BREADCRUMB_MY, BASE_URL . '/post/my');
        $this->addBreadcrumb(LANG_ACTION_POSTS_FRONT_CREATE_TITLE);
        $this->setPageTitle(LANG_ACTION_POSTS_FRONT_CREATE_TITLE);

        $data = $this->buildFormData($post);
        $data['title'] = LANG_ACTION_POSTS_FRONT_CREATE_TITLE;

        $this->render('front/posts/form', $data);
    }

    private function handleSubmit($userId) {
        if (!$this->validateCsrf()) {
            $this->redirectWithError(LANG_ACTION_POSTS_FRONT_ERROR_CSRF, BASE_URL . '/post/create');
            return;
        }

        try {
            $title = trim((string)($_POST['title'] ?? ''));

            if ($title === '') {
                throw new \Exception(LANG_ACTION_POSTS_FRONT_ERROR_TITLE_REQUIRED);
            }

            $blocks = $this->getSubmittedBlocks();
            $this->validateFrontBlocks($blocks);

            $categoryId = $this->resolveCategoryId($_POST['category_id'] ?? null);

            $availableCategories = $this->categoryModel->getAll();
            if (class_exists('PostAuthoringHelper')) {
                $availableCategories = \PostAuthoringHelper::filterCategories($availableCategories);
            }

            if (!empty($availableCategories) && $categoryId === null) {
                throw new \Exception(LANG_ACTION_POSTS_FRONT_ERROR_CATEGORY_REQUIRED);
            }

            $requestedStatus = ($_POST['status_action'] ?? 'draft') === 'publish' ? 'publish' : 'draft';
            $status = class_exists('PostAuthoringHelper')
                ? \PostAuthoringHelper::resolveStatusOnCreate($requestedStatus)
                : 'draft';

            $postData = [
                'title' => $title,
                'short_description' => trim((string)($_POST['short_description'] ?? '')) ?: null,
                'slug' => $this->postModel->createSlug($title),
                'category_id' => $categoryId,
                'user_id' => $userId,
                'status' => $status,
                'featured_image' => $this->processFeaturedImage(),
                'password_protected' => !empty($_POST['password_protected']) ? 1 : 0,
                'password' => !empty($_POST['password_protected']) ? trim((string)($_POST['password'] ?? '')) : null,
                'is_adult' => !empty($_POST['is_adult']) ? 1 : 0,
                'allow_comments' => 1,
                'show_cover_in_list' => 1,
                'show_cover_in_post' => 1,
                'show_to_groups' => null,
                'hide_from_groups' => null,
            ];

            $postId = $this->postModel->create($postData);

            if (!$postId) {
                throw new \Exception(LANG_ACTION_POSTS_FRONT_ERROR_SAVE);
            }

            $this->processPostBlocks($postId, $blocks);
            $this->savePostTags($postId);
            $this->savePostCustomFields($postId);

            $this->notifyAboutStatus($postId, $status, null);

            $message = $status === 'pending'
                ? LANG_ACTION_POSTS_FRONT_SUCCESS_PENDING
                : ($status === 'published' ? LANG_ACTION_POSTS_FRONT_SUCCESS_PUBLISHED : LANG_ACTION_POSTS_FRONT_SUCCESS_DRAFT);

            $this->redirectWithSuccess($message, BASE_URL . '/post/my');

        } catch (\Exception $e) {
            \Notification::error($e->getMessage());
            $this->renderForm(array_merge($_POST, ['id' => 0]));
        }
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

    private function notifyAboutStatus($postId, $status, $post) {
        if (!class_exists('NotificationModel') || $status !== 'pending') {
            return;
        }

        try {
            $model = new \NotificationModel($this->db);
            $model->notifyPostPending($postId);
            $model->notifyAdminsPostPending($postId);
        } catch (\Throwable $e) {

        }
    }
}
