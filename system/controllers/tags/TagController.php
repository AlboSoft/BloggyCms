<?php

class TagController extends Controller {

    private $tagModel;
    private $postModel;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_TAGS_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => true,
        'description' => LANG_CONTROLLER_TAGS_MANIFEST_DESCRIPTION
    ];

    public function getDefaultSettings() {
        return [];
    }

    public function __construct($db) {
        parent::__construct($db);

        $this->tagModel = new TagModel($db);
        $this->postModel = new PostModel($db);

    }

    public function getSystemName() {
        return 'tags';
    }

    private function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public function indexAction() {
        $action = new \tags\actions\Index($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminIndexAction() {
        $action = new \tags\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction() {
        $action = new \tags\actions\Create($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \tags\actions\Edit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \tags\actions\Delete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function showAction($slug) {
        $action = new \tags\actions\Show($this->db, ['slug' => $slug]);
        $action->setController($this);
        return $action->execute();
    }

    public function searchAction() {
        $action = new \tags\actions\Search($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAjaxAction() {
        $action = new \tags\actions\CreateAjax($this->db);
        $action->setController($this);
        return $action->execute();
    }

}