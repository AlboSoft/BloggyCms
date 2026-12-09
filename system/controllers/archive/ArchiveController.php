<?php

class ArchiveController extends Controller {

    private $postModel;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_ARCHIVE_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => false,
        'description' => LANG_CONTROLLER_ARCHIVE_MANIFEST_DESCRIPTION
    ];

    public function __construct($db) {
        parent::__construct($db);
        $this->postModel = new PostModel($db);
    }

    public function indexAction() {
        $action = new \archive\actions\Index($this->db);
        $action->setController($this);
        return $action->execute();
    }
}