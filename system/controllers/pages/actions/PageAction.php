<?php

namespace pages\actions;

abstract class PageAction {

    protected $db;
    protected $params;
    protected $controller;
    protected $pageModel;
    protected $postBlockModel;
    protected $postBlockManager;
    protected $breadcrumbs;
    protected $pageTitle;

    public function __construct($db, $params = []) {
        $this->db = $db;
        $this->params = $params;
        $this->pageModel = new \PageModel($db);
        $this->postBlockModel = new \PostBlockModel($db);
        $this->postBlockManager = new \PostBlockManager($db);
        $this->breadcrumbs = new \BreadcrumbsManager($db);
        $this->pageTitle = '';
        \BreadcrumbsHelper::setManager($this->breadcrumbs);
    }

    public function setController($controller) {
        $this->controller = $controller;
    }

    abstract public function execute();

    protected function addBreadcrumb($title, $url = null) {
        $this->breadcrumbs->add($title, $url);
        return $this;
    }

    protected function prependBreadcrumb($title, $url = null) {
        $this->breadcrumbs->prepend($title, $url);
        return $this;
    }

    protected function clearBreadcrumbs() {
        $this->breadcrumbs->clear();
        return $this;
    }

    protected function setPageTitle($title) {
        $this->pageTitle = $title;
        return $this;
    }

    protected function render($template, $data = []) {
        if (!$this->controller) {
            throw new \Exception('Controller not set for Action');
        }

        if (!isset($data['breadcrumbs'])) {
            $data['breadcrumbs'] = $this->breadcrumbs;
        }

        if (!isset($data['title']) && $this->pageTitle) {
            $data['title'] = $this->pageTitle;
        }

        $this->controller->render($template, $data);
    }

    protected function redirect($url) {
        if ($this->controller) {
            $this->controller->redirect($url);
        } else {
            header('Location: ' . $url);
            exit;
        }
    }

    protected function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    protected function getBreadcrumbs() {
        return $this->breadcrumbs;
    }

    protected function processPageBlocks($pageId, $blocksData) {
        $this->validatePageBlocks($blocksData);

        $this->db->beginTransaction();
        try {
            $this->postBlockModel->deleteByPage($pageId);

            foreach ($blocksData as $index => $block) {
                $this->processSingleBlock($pageId, $block, $index);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    protected function validatePageBlocks($blocksData) {
        foreach ($blocksData as $block) {
            if (!is_array($block) || empty($block['type'])) {
                throw new \Exception(LANG_ACTION_PAGES_BLOCK_INVALID);
            }

            $postBlock = $this->postBlockManager->getPostBlock($block['type']);
            if ($postBlock && $postBlock['class']) {
                list($isValid, $errors) = $postBlock['class']->validateSettings($block['settings'] ?? []);
                if (!$isValid) {
                    throw new \Exception(sprintf(LANG_ACTION_PAGES_BLOCK_SETTINGS_ERRORS, $postBlock['name'], implode(', ', $errors)));
                }
            }
        }
    }

    private function processSingleBlock($pageId, $block, $index) {
        $blockType = $block['type'] ?? '';
        $content = $block['content'] ?? [];
        $settings = $block['settings'] ?? [];

        if ($blockType === 'ListBlock') {
            $content = $this->normalizeListBlockContent($content);
        }

        $this->postBlockModel->createForPage(
            $pageId,
            $blockType,
            $content,
            $settings,
            $index
        );
    }

    private function normalizeListBlockContent($content) {
        $normalizedContent = $content;
        if (isset($content['items']) && is_array($content['items'])) {
            $normalizedContent['items'] = $this->normalizeListItems($content['items']);
        }
        elseif (isset($content['items']) && is_string($content['items'])) {
            $normalizedContent['items'] = $this->normalizeStringItems($content['items']);
        }
        else {
            $normalizedContent['items'] = [];
        }

        return $normalizedContent;
    }

    private function normalizeListItems($items) {
        $normalizedItems = [];

        foreach ($items as $itemText) {
            $normalizedItem = $this->normalizeListItem($itemText);
            if ($normalizedItem !== null) {
                $normalizedItems[] = $normalizedItem;
            }
        }

        return $normalizedItems;
    }

    private function normalizeListItem($item) {
        if (is_string($item)) {
            $trimmedText = trim($item);
            return !empty($trimmedText) ? ['text' => $trimmedText] : null;
        }

        if (is_array($item) && isset($item['text']) && is_string($item['text'])) {
            $trimmedText = trim($item['text']);
            return !empty($trimmedText) ? ['text' => $trimmedText] : null;
        }

        return null;
    }

    private function normalizeStringItems($itemsString) {
        $trimmedText = trim($itemsString);
        if (!empty($trimmedText)) {
            return [['text' => $trimmedText]];
        }

        return [];
    }
}