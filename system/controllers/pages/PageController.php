<?php

class PageController extends Controller {

    private $pageModel;
    private $postBlockModel;
    private $postBlockManager;

    public function __construct($db) {
        parent::__construct($db);
        $this->pageModel = new PageModel($db);
        $this->postBlockModel = new PostBlockModel($db);
        $this->postBlockManager = new PostBlockManager($db);
    }

    public function getSystemName() {
        return 'pages';
    }

    public function showAction($slug = null) {
        $action = new \pages\actions\Show($this->db, ['slug' => $slug]);
        $action->setController($this);
        return $action->execute();
    }

    private function preparePageBlocks($pageId) {

        $blocks = $this->postBlockModel->getByPage($pageId);

        $this->loadBlockAssets($blocks);

        $processedBlocks = [];
        foreach ($blocks as $block) {
            $processedBlocks[] = $this->processSingleBlock($block);
        }

        return $processedBlocks;
    }

    private function loadBlockAssets($blocks) {
        $blocksData = [];
        foreach ($blocks as $block) {
            $blocksData[] = [
                'type' => $block['type']
            ];
        }

        $this->postBlockManager->loadFrontendAssetsForBlocks($blocksData);
    }

    private function processSingleBlock($block) {
        $content = $this->decodeJsonIfNeeded($block['content']);
        $settings = $this->decodeJsonIfNeeded($block['settings'], true);

        $dbSettings = $this->postBlockModel->getBlockSettings($block['type']);

        $mergedSettings = array_merge($dbSettings, $settings);

        $processedContent = $this->postBlockManager->processPostBlockContent(
            $content,
            $block['type'],
            $mergedSettings
        );

        return [
            'type' => $block['type'],
            'content' => $processedContent,
            'settings' => $mergedSettings
        ];
    }

    private function decodeJsonIfNeeded($data, $defaultArray = false) {

        if (is_string($data)) {
            $cleaned = stripslashes($data);
            $decoded = json_decode($cleaned, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            } else {
                $decoded = json_decode($data, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return $defaultArray ? [] : $data;
    }

    private function prepareCustomFields($entityType, $entityId) {
        $fieldModel = new \FieldModel($this->db);
        $customFields = $fieldModel->getActiveByEntityType($entityType);

        $fieldValues = [];
        foreach ($customFields as $field) {
            $fieldValues[$field['system_name']] = [
                'value' => $fieldModel->getFieldValue($entityType, $entityId, $field['system_name']),
                'field' => $field
            ];
        }

        return $fieldValues;
    }

    private function handleError($message, $redirectUrl) {
        \Notification::error($message);
        $this->redirect($redirectUrl);
    }
}