<?php

class AdminHtmlBlockTypeController extends Controller {

    private $blockTypeManager;

    public function __construct($db) {
        parent::__construct($db);
        $this->blockTypeManager = new HtmlBlockTypeManager($db);
    }

    public function adminIndexAction() {
        $action = new \html_blocks\actions\AdminTypeIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($systemName = null) {
        $action = new \html_blocks\actions\AdminTypeDelete($this->db);
        $action->setController($this);
        $action->setSystemName($systemName);
        return $action->execute();
    }

    public function toggleAction($systemName = null) {
        $action = new \html_blocks\actions\AdminTypeToggle($this->db);
        $action->setController($this);
        $action->setSystemName($systemName);
        return $action->execute();
    }
}