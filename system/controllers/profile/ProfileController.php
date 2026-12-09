<?php

class ProfileController extends Controller {

    public function indexAction() {
        $action = new \profile\actions\Index($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function showAction($username = null) {
        $action = new \profile\actions\Show($this->db);
        $action->setController($this);
        $action->setUsername($username);
        return $action->execute();
    }

    public function editAction() {
        $action = new \profile\actions\Edit($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function updateAction() {
        $action = new \profile\actions\Update($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function sessionsAction() {
        $action = new \profile\actions\Sessions($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function terminateSessionAction() {
        $action = new \profile\actions\TerminateSession($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function terminateAllSessionsAction() {
        $action = new \profile\actions\TerminateAllSessions($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction() {
        $action = new \profile\actions\Delete($this->db);
        $action->setController($this);
        return $action->execute();
    }
}