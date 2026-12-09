<?php

namespace posts\actions;

abstract class PostFrontAction extends PostAction {

    protected function checkAuthentication() {
        $userId = (int)($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'] ?? BASE_URL;
            $this->redirect(BASE_URL . '/login');
            exit;
        }

        return $userId;
    }

    protected function requireCreatePermission($json = false) {
        if (class_exists('PostAuthoringHelper') && \PostAuthoringHelper::canCreatePosts()) {
            return true;
        }

        $message = defined('LANG_ACTION_POSTS_FRONT_NO_CREATE_PERMISSION')
            ? LANG_ACTION_POSTS_FRONT_NO_CREATE_PERMISSION
            : 'Post creation is not allowed';

        if ($json) {
            $this->jsonResponse(['success' => false, 'message' => $message], 403);
        }

        $this->redirectWithError($message, BASE_URL);
        return false;
    }

    protected function validateCsrf() {
        if (!class_exists('CsrfToken')) {
            return true;
        }

        return \CsrfToken::verifyRequest();
    }

    protected function csrfToken() {
        return class_exists('CsrfToken') ? \CsrfToken::getPersistentToken() : '';
    }

    protected function jsonResponse(array $data, $status = 200) {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirectWithError($message, $path) {
        \Notification::error($message);
        $this->redirect($path);
        exit;
    }

    protected function redirectWithSuccess($message, $path) {
        \Notification::success($message);
        $this->redirect($path);
        exit;
    }

    protected function buildFormData($post = null) {
        $allCategories = $this->categoryModel->getAll();
        $categories = class_exists('PostAuthoringHelper')
            ? \PostAuthoringHelper::filterCategories($allCategories)
            : $allCategories;

        $customFields = $this->fieldModel->getActiveByEntityType('post');
        if (class_exists('PostAuthoringHelper')) {
            $customFields = \PostAuthoringHelper::filterFields($customFields);
        }

        $availableBlocks = [];
        foreach ($this->postBlockManager->getPostBlocksForJS() as $systemName => $block) {
            if (class_exists('PostAuthoringHelper') && !\PostAuthoringHelper::canUseBlockOnFrontend($systemName)) {
                continue;
            }
            $availableBlocks[$systemName] = $block;
        }

        $this->postBlockManager->loadAllPostBlockAdminAssetsForFrontend();

        $maxTags = (int)\SettingsHelper::get('controller_tags', 'max_tags_per_post', 10);

        $postTags = [];
        $preparedBlocks = [];
        if (!empty($post['id'])) {
            $postTags = $this->tagModel->getForPost((int)$post['id']);
            $preparedBlocks = $this->preparePostBlocks((int)$post['id']);
        }

        return [
            'post' => $post,
            'isEdit' => !empty($post['id']),
            'categories' => $categories,
            'customFields' => $customFields,
            'availableBlocks' => $availableBlocks,
            'maxTags' => $maxTags,
            'postTags' => $postTags,
            'preparedBlocks' => $preparedBlocks,
            'csrfToken' => $this->csrfToken(),
            'canPublishWithoutModeration' => class_exists('PostAuthoringHelper') && \PostAuthoringHelper::canPublishWithoutModeration(),
        ];
    }

    protected function preparePostBlocks($postId) {
        $blocks = $this->postBlockModel->getByPost($postId);
        $prepared = [];

        foreach ($blocks as $block) {
            $content = $block['content'];
            $settings = $block['settings'];

            if (is_string($content)) {
                $decoded = json_decode($content, true);
                $content = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $content;
            }

            if (is_string($settings)) {
                $decoded = json_decode($settings, true);
                $settings = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $settings;
            }

            $prepared[] = [
                'id' => 'block_' . $block['id'],
                'type' => $block['type'],
                'content' => $content,
                'settings' => $settings,
                'order' => (int)($block['order'] ?? 0)
            ];
        }

        return $prepared;
    }

    protected function resolveCategoryId($categoryId) {
        if ($categoryId === null || $categoryId === '' || $categoryId === 'NULL') {
            return null;
        }

        $categoryId = (int)$categoryId;
        $category = $this->categoryModel->getById($categoryId);

        if (!$category) {
            throw new \Exception(LANG_ACTION_POSTS_FRONT_ERROR_CATEGORY_NOT_FOUND);
        }

        if (class_exists('PostAuthoringHelper') && !\PostAuthoringHelper::canUseCategory($category)) {
            throw new \Exception(LANG_ACTION_POSTS_FRONT_ERROR_CATEGORY_FORBIDDEN);
        }

        return $categoryId;
    }

    protected function validateFrontBlocks($blocks) {
        if (empty($blocks)) {
            return;
        }

        foreach ($blocks as $block) {
            if (!is_array($block) || empty($block['type'])) {
                throw new \Exception(LANG_ACTION_POSTS_BLOCK_INVALID);
            }

            if (!class_exists('PostAuthoringHelper')) {
                continue;
            }

            if (!\PostAuthoringHelper::canUseBlockOnFrontend($block['type'])) {
                throw new \Exception(sprintf(LANG_ACTION_POSTS_FRONT_ERROR_BLOCK_FORBIDDEN, $block['type']));
            }
        }
    }

    protected function savePostTags($postId) {
        $this->db->query("DELETE FROM post_tags WHERE post_id = ?", [$postId]);

        if (empty($_POST['tags_json'])) {
            return;
        }

        $tags = json_decode($_POST['tags_json'], true);
        if (!is_array($tags)) {
            return;
        }

        foreach (array_unique(array_map('intval', $tags)) as $tagId) {
            if ($tagId <= 0) {
                continue;
            }

            $this->db->query(
                "INSERT INTO post_tags (post_id, tag_id) VALUES (?, ?)",
                [$postId, $tagId]
            );
        }
    }

    protected function savePostCustomFields($postId) {
        $fieldManager = new \FieldManager($this->db);
        $customFields = $this->fieldModel->getActiveByEntityType('post');

        if (class_exists('PostAuthoringHelper')) {
            $customFields = \PostAuthoringHelper::filterFields($customFields);
        }

        foreach ($customFields as $field) {
            try {
                $value = $fieldManager->processFieldValue($field, $_POST, $_FILES);
                if ($value !== null) {
                    $this->fieldModel->saveFieldValue('post', $postId, $field['system_name'], $value);
                }
            } catch (\Exception $e) {
                \Notification::error($e->getMessage());
            }
        }
    }

    protected function processFeaturedImage() {
        if (!empty($_POST['uploaded_image_path'])) {
            $candidate = basename((string)$_POST['uploaded_image_path']);

            if ($candidate === $_POST['uploaded_image_path']
                && preg_match('/^[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|gif|webp)$/i', $candidate)
                && is_file(UPLOADS_PATH . '/images/' . $candidate)) {
                return $candidate;
            }
        }

        if (!empty($_FILES['featured_image']['tmp_name'])) {
            $uploadDir = UPLOADS_PATH . '/images/';
            return \FileUpload::uploadImage($_FILES['featured_image'], $uploadDir, 5120);
        }

        return null;
    }
}
