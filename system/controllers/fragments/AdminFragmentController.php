<?php

class AdminFragmentController extends Controller {

    private $fragmentModel;

    public function __construct($db) {
        parent::__construct($db);
        $this->fragmentModel = new FragmentModel($db);
    }

    public function adminIndexAction() {
        $action = new \fragments\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function createAction() {
        $action = new \fragments\actions\AdminCreate($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \fragments\actions\AdminEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \fragments\actions\AdminDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function fieldsAction($id) {
        $action = new \fragments\actions\AdminFields($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function entriesAction($id) {
        $action = new \fragments\actions\AdminEntries($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function entryCreateAction($id) {
        $action = new \fragments\actions\AdminEntryCreate($this->db, ['fragment_id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function entryEditAction($id) {
        $action = new \fragments\actions\AdminEntryEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function entryDeleteAction($id) {
        $action = new \fragments\actions\AdminEntryDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function reorderEntriesAction() {
        $action = new \fragments\actions\AdminReorderEntries($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function fieldCreateAction($fragment_id) {
        $action = new \fragments\actions\AdminFieldCreate($this->db, ['fragment_id' => $fragment_id]);
        $action->setController($this);
        return $action->execute();
    }

    public function fieldEditAction($id) {
        $action = new \fragments\actions\AdminFieldEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function fieldDeleteAction($id) {
        $action = new \fragments\actions\AdminFieldDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function fieldReorderAction() {
        $action = new \fragments\actions\AdminFieldReorder($this->db);
        $action->setController($this);
        return $action->execute();
    }

}