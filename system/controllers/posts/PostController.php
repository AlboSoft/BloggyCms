<?php

class PostController extends Controller {

    private $postModel;
    private $categoryModel;
    private $tagModel;
    private $commentModel;
    private $postBlockModel;
    private $settingsModel;
    private $fieldModel;
    private $postBlockManager;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_POSTS_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => true,
        'description' => LANG_CONTROLLER_POSTS_MANIFEST_DESCRIPTION
    ];

    public function __construct($db) {
        parent::__construct($db);

        $this->postModel = new PostModel($db);
        $this->categoryModel = new CategoryModel($db);
        $this->tagModel = new TagModel($db);
        $this->commentModel = new CommentModel($db);
        $this->postBlockModel = new PostBlockModel($db);
        $this->settingsModel = new SettingsModel($db);
        $this->fieldModel = new FieldModel($db);
        $this->postBlockManager = new PostBlockManager($db);

    }

    public function getSystemName() {
        return 'posts';
    }

    private function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public function createAction() {
        $action = new \posts\actions\Create($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \posts\actions\Edit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \posts\actions\Delete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function showAction($slug) {
        $action = new \posts\actions\Show($this->db, ['slug' => $slug]);
        $action->setController($this);
        return $action->execute();
    }

    public function frontCreateAction() {
        $action = new \posts\actions\FrontCreate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function frontEditAction($id) {
        $action = new \posts\actions\FrontEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function frontMyAction() {
        $action = new \posts\actions\FrontMy($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function frontDeleteAction($id) {
        $action = new \posts\actions\FrontDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function adminIndexAction() {
        $action = new \posts\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function allAction() {
        $action = new \posts\actions\All($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function indexAction() {
        $action = new \posts\actions\Index($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function uploadImageAction() {
        $action = new \posts\actions\UploadImage($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function checkPasswordAction($id) {
        $action = new \posts\actions\CheckPassword($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function checkAgeAction($id) {
        $action = new \posts\actions\CheckAge($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function voteAction($id) {
        $action = new \posts\actions\Vote($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function toggleStatusAction($id) {
        $action = new \posts\actions\ToggleStatus($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function moderateAction($id) {
        $action = new \posts\actions\Moderate($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function uploadFeaturedImageAction() {
        $action = new \posts\actions\UploadFeaturedImage($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function uploadGalleryImagesAction() {
        $action = new \posts\actions\UploadGalleryImages($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function uploadBlockImageAction() {
        $action = new \posts\actions\UploadBlockImage($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function likeAction($id) {
        $action = new \posts\actions\Like($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function reactionAction($id) {
        $action = new \posts\actions\Reaction($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function bookmarkAction($id) {
        $action = new \posts\actions\Bookmark($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function bookmarksAction() {
        $action = new \posts\actions\Bookmarks($this->db);
        $action->setController($this);
        return $action->execute();
    }

}