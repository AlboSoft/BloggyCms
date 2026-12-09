<?php

class NotificationsController extends Controller {

    private $notificationModel;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_NOTIFICATIONS_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => false,
        'description' => LANG_CONTROLLER_NOTIFICATIONS_MANIFEST_DESCRIPTION
    ];

    public function __construct($db) {
        parent::__construct($db);
        $this->notificationModel = new NotificationModel($db);
    }

    public function getSystemName() {
        return 'notifications';
    }

    public function indexAction() {
        $action = new \notifications\actions\FrontIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function readAction($id) {
        $action = new \notifications\actions\FrontMarkAsRead($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function readAllAction() {
        $action = new \notifications\actions\FrontMarkAllAsRead($this->db);
        $action->setController($this);
        return $action->execute();
    }
}
