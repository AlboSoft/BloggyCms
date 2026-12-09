<?php

class AdminAddonsController extends Controller {

    private $addonModel;

    public function __construct($db) {
        parent::__construct($db);
        $this->addonModel = new AddonModel($db);
    }

    public function adminIndexAction() {
        $action = new \addons\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function installAction() {
        $action = new \addons\actions\AdminInstall($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function uploadAction() {
        $action = new \addons\actions\AdminUpload($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function deleteAction($id) {
        $action = new \addons\actions\AdminDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function infoAction($id) {
        $action = new \addons\actions\AdminInfo($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function checkUpdatesAction() {
        $action = new \addons\actions\AdminCheckUpdates($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function analyzeAction() {
        $action = new \addons\actions\AdminAnalyze($this->db);
        $action->setController($this);
        return $action->execute();
    }

}
