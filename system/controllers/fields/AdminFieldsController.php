<?php

class AdminFieldsController extends Controller {

    private $fieldModel;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_FIELDS_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => false,
        'description' => LANG_CONTROLLER_FIELDS_MANIFEST_DESCRIPTION
    ];

    public function __construct($db) {
        parent::__construct($db);

        $this->fieldModel = new FieldModel($db);
    }

    public function adminIndexAction() {
        $action = new \fields\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function entityAction($entityType) {
        $action = new \fields\actions\AdminEntity($this->db, ['entityType' => $entityType]);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction($entityType) {
        $action = new \fields\actions\AdminCreate($this->db, ['entityType' => $entityType]);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \fields\actions\AdminEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \fields\actions\AdminDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function toggleAction($id) {
        $action = new \fields\actions\AdminToggle($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function getSettingsAction($type) {
        $action = new \fields\actions\AdminGetSettings($this->db, ['type' => $type]);
        $action->setController($this);
        return $action->execute();
    }
}