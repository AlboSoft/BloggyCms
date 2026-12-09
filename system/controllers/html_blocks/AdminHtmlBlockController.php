<?php

class AdminHtmlBlockController extends Controller {

    private $htmlBlockModel;
    private $blockTypeManager;

    public function __construct($db) {
        parent::__construct($db);
        $this->htmlBlockModel = new HtmlBlockModel($db);
        $this->blockTypeManager = new HtmlBlockTypeManager($db);
    }

    public function adminIndexAction() {
        $action = new \html_blocks\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function selectTypeAction() {
        $action = new \html_blocks\actions\AdminSelectType($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction() {
        $action = new \html_blocks\actions\AdminCreate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id = null) {
        if (!$id) {
            \Notification::error('ID блока не указан');
            $this->redirect(ADMIN_URL . '/html-blocks');
            return;
        }

        $action = new \html_blocks\actions\AdminEdit($this->db);
        $action->setController($this);
        $action->setId($id);
        return $action->execute();
    }

    public function deleteAction($id = null) {
        if (!$id) {
            \Notification::error('ID блока не указан');
            $this->redirect(ADMIN_URL . '/html-blocks');
            return;
        }

        $action = new \html_blocks\actions\AdminDelete($this->db);
        $action->setController($this);
        $action->setId($id);
        return $action->execute();
    }

    public function getBlockSettingsAction() {
        $action = new \html_blocks\actions\AdminGetBlockSettings($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function getBlockTemplatesAction() {
        $action = new \html_blocks\actions\AdminGetBlockTemplates($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function getBlockAssetsAction() {
        $action = new \html_blocks\actions\AdminGetBlockAssets($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function getFragmentsAction() {
        $action = new \html_blocks\actions\AdminGetFragments($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function clearCacheAction() {
        $action = new \html_blocks\actions\AdminClearCache($this->db);
        $action->setController($this);
        return $action->execute();
    }

}