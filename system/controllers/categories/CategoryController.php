<?php

class CategoryController extends Controller {

    private $categoryModel;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_CATEGORIES_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => true,
        'description' => LANG_CONTROLLER_CATEGORIES_MANIFEST_DESCRIPTION
    ];

    public function getDefaultSettings() {
        return [
            'category_layout' => 'grid',
            'show_category_images' => true,
            'category_posts_per_page' => 12
        ];
    }

    public function __construct($db) {
        parent::__construct($db);
        $this->categoryModel = new CategoryModel($db);

        $currentAction = $_GET['action'] ?? '';
    }

    public function getSystemName() {
        return 'categories';
    }

    private function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public function adminIndexAction() {
        $action = new \categories\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction() {
        $action = new \categories\actions\Create($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \categories\actions\Edit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \categories\actions\Delete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function showAction($slug) {
        $action = new \categories\actions\Show($this->db, ['slug' => $slug]);
        $action->setController($this);
        return $action->execute();
    }

    public function checkPasswordAction($id) {
        $action = new \categories\actions\CheckPassword($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function reorderAction() {
        $action = new \categories\actions\Reorder($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function uploadImageAction() {
        $action = new \categories\actions\UploadImage($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function indexAction() {
        $action = new \categories\actions\Index($this->db);
        $action->setController($this);
        return $action->execute();
    }

}