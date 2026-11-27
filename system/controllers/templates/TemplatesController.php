<?php

/**
* Контроллер редактора шаблонов с автоматическими резервными копиями
*/
class TemplatesController extends Controller {

    protected $controllerInfo = [
        'name' => 'Template Editor',
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => false,
    ];

    public function getSystemName() {
        return 'templates';
    }

    public function adminIndexAction() {
        $action = new \templates\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminReadAction() {
        $action = new \templates\actions\AdminRead($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminSaveAction() {
        $action = new \templates\actions\AdminSave($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminBackupsAction() {
        $action = new \templates\actions\AdminBackups($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminRestoreAction() {
        $action = new \templates\actions\AdminRestore($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminDeleteBackupAction() {
        $action = new \templates\actions\AdminDeleteBackup($this->db);
        $action->setController($this);
        return $action->execute();
    }
}