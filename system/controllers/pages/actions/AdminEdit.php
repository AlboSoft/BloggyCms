<?php

namespace pages\actions;

class AdminEdit extends PageAction {

    protected $id;

    public function setId($id) {
        $this->id = $id;
    }

    public function execute() {

        if (!$this->validatePageId()) {
            return;
        }

        try {
            $page = $this->loadPage();

            $this->addBreadcrumb(LANG_ACTION_PAGES_ADMINEDIT_BREADCRUMB_DASHBOARD, ADMIN_URL);
            $this->addBreadcrumb(LANG_ACTION_PAGES_ADMINEDIT_BREADCRUMB_PAGES, ADMIN_URL . '/pages');
            $this->addBreadcrumb(LANG_ACTION_PAGES_ADMINEDIT_BREADCRUMB_EDIT . html($page['title']));

            $this->postBlockManager->loadAllPostBlockAssets();

            $preparedBlocks = $this->loadAndPrepareBlocks();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handlePostRequest($page);
                return;
            }

            $this->renderEditForm($page, $preparedBlocks);

        } catch (\Exception $e) {
            $this->handleLoadError($e);
        }
    }

    private function validatePageId() {
        if (!$this->id) {
            \Notification::error(LANG_ACTION_PAGES_ADMINEDIT_ID_NOT_SPECIFIED);
            $this->redirect(ADMIN_URL . '/pages');
            return false;
        }
        return true;
    }

    private function loadPage() {
        $page = $this->pageModel->getById($this->id);

        if (!$page) {
            throw new \Exception(LANG_ACTION_PAGES_ADMINEDIT_PAGE_NOT_FOUND);
        }

        return $page;
    }

    private function loadAndPrepareBlocks() {
        $blocks = $this->postBlockModel->getByPage($this->id);
        $preparedBlocks = [];

        foreach ($blocks as $block) {
            $preparedBlocks[] = $this->prepareBlockData($block);
        }

        return $preparedBlocks;
    }

    private function prepareBlockData($block) {
        $content = $this->normalizeBlockContent($block['content'], $block['type']);

        $settings = $this->normalizeBlockSettings($block['settings']);

        return [
            'id' => 'block_' . $block['id'],
            'type' => $block['type'],
            'content' => $content,
            'settings' => $settings,
            'order' => (int)($block['order'] ?? 0)
        ];
    }

    private function normalizeBlockContent($content, $blockType) {
        if (is_string($content)) {
            $decoded = json_decode($content, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $content = $decoded;
            } else {
                $content = ['text' => $content];
            }
        }

        if (!is_array($content)) {
            $content = ['text' => (string)$content];
        }

        if ($blockType === 'ListBlock' && isset($content['items']) && !is_array($content['items'])) {
            $content['items'] = [['text' => (string)$content['items']]];
        }

        return $content;
    }

    private function normalizeBlockSettings($settings) {
        if (is_string($settings)) {
            $decoded = json_decode($settings, true);
            return (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : [];
        }

        return is_array($settings) ? $settings : [];
    }

    private function handlePostRequest($page) {
        try {
            $this->validateRequiredFields();
            $this->updatePageData();
            $this->updatePageBlocks();
            $this->updateCustomFields();
            $this->handleUpdateSuccess();
        } catch (\Exception $e) {
            $this->handleUpdateError($e);
        }
    }

    private function validateRequiredFields() {
        if (empty($_POST['title'])) {
            throw new \Exception(LANG_ACTION_PAGES_ADMINEDIT_TITLE_REQUIRED);
        }
    }

    private function updatePageData() {
        $data = [
            'title' => $_POST['title'],
            'status' => $_POST['status'] ?? 'draft',
            'parent_id' => isset($_POST['parent_id']) && $_POST['parent_id'] !== ''
                ? (int)$_POST['parent_id']
                : null
        ];

        if (!empty($_POST['slug'])) {
            $data['slug'] = $this->sanitizeSlug($_POST['slug']);
        }

        $this->pageModel->update($this->id, $data);
    }

    private function sanitizeSlug($slug) {
        $slug = mb_strtolower(trim($slug), 'UTF-8');
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-');
    }

    private function updatePageBlocks() {
        if (!empty($_POST['post_blocks'])) {
            $blocksData = json_decode($_POST['post_blocks'], true);

            if (json_last_error() !== JSON_ERROR_NONE || !is_array($blocksData)) {
                throw new \Exception(LANG_ACTION_PAGES_ADMINEDIT_INVALID_BLOCKS_DATA);
            }

            $this->processPageBlocks($this->id, $blocksData);
        } else {
            $this->postBlockModel->deleteByPage($this->id);
        }
    }

    private function updateCustomFields() {
        $fieldModel = new \FieldModel($this->db);
        $fieldManager = new \FieldManager($this->db);
        $customFields = $fieldModel->getActiveByEntityType('page');
        $currentValues = $this->getCurrentFieldValues($fieldModel, $customFields);

        foreach ($customFields as $field) {
            $this->processCustomField($field, $fieldModel, $fieldManager, $currentValues);
        }
    }

    private function getCurrentFieldValues($fieldModel, $customFields) {
        $currentValues = [];
        foreach ($customFields as $field) {
            $currentValues[$field['system_name']] = $fieldModel->getFieldValue('page', $this->id, $field['system_name']);
        }
        return $currentValues;
    }

    private function processCustomField($field, $fieldModel, $fieldManager, $currentValues) {
        try {
            $value = $fieldManager->processFieldValue($field, $_POST, $_FILES, $currentValues);

            $config = is_array($field['config'])
                ? $field['config']
                : json_decode($field['config'] ?? '{}', true);

            $fieldModel->saveFieldValue(
                'page',
                $this->id,
                $field['system_name'],
                $value
            );

        } catch (\Exception $e) {
            \Notification::error(sprintf(LANG_ACTION_PAGES_ADMINEDIT_FIELD_ERROR, $field['name'], $e->getMessage()));
        }
    }

    private function handleUpdateSuccess() {
        if ($this->isAjaxRequest()) {
            $this->sendJsonResponse(true, LANG_ACTION_PAGES_ADMINEDIT_SUCCESS_JSON, [
                'redirect' => ADMIN_URL . '/pages'
            ]);
            exit;
        }

        \Notification::success(LANG_ACTION_PAGES_ADMINEDIT_SUCCESS);
        $this->redirect(ADMIN_URL . '/pages');
    }

    private function handleUpdateError($e) {
        if ($this->isAjaxRequest()) {
            $this->sendJsonResponse(false, $e->getMessage());
            exit;
        }

        \Notification::error(LANG_ACTION_PAGES_ADMINEDIT_UPDATE_ERROR . $e->getMessage());

        try {
            $page = $this->loadPage();
            $this->renderEditForm($page, $this->prepareBlocksFromPost());
        } catch (\Exception $inner) {
            $this->redirect(ADMIN_URL . '/pages');
        }
    }

    private function prepareBlocksFromPost() {
        $preparedBlocks = [];

        if (!empty($_POST['post_blocks'])) {
            $blocksData = json_decode($_POST['post_blocks'], true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($blocksData)) {
                foreach ($blocksData as $index => $block) {
                    if (!is_array($block)) {
                        continue;
                    }
                    $preparedBlocks[] = [
                        'id' => $block['id'] ?? 'block_' . $index,
                        'type' => $block['type'] ?? '',
                        'content' => $block['content'] ?? [],
                        'settings' => $block['settings'] ?? [],
                        'order' => (int)($block['order'] ?? $index)
                    ];
                }
            }
        }

        return $preparedBlocks;
    }

    private function sendJsonResponse($success, $message, $extra = []) {
        header('Content-Type: application/json');
        echo json_encode(array_merge(
            ['success' => $success, 'message' => $message],
            $extra
        ));
    }

    private function renderEditForm($page, $preparedBlocks) {

        $availableParents = $this->pageModel->getAvailableParents($page['id']);

        $this->render('admin/pages/edit', [
            'page' => $page,
            'preparedBlocks' => $preparedBlocks,
            'postBlockManager' => $this->postBlockManager,
            'pageTitle' => LANG_ACTION_PAGES_ADMINEDIT_PAGE_TITLE,
            'availableParents' => $availableParents
        ]);
    }

    private function handleLoadError($e) {
        \Notification::error(LANG_ACTION_PAGES_ADMINEDIT_LOAD_ERROR . $e->getMessage());
        $this->redirect(ADMIN_URL . '/pages');
    }

    private function handleAccessDenied() {
        \Notification::error(LANG_ACTION_PAGES_ADMINEDIT_ACCESS_DENIED);
        $this->redirect(ADMIN_URL . '/login');
    }
}