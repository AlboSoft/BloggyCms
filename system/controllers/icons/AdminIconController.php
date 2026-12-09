<?php

class AdminIconController extends Controller {

    public function adminIndexAction() {
        $action = new \icons\actions\AdminIndex();
        $action->setController($this);
        return $action->execute();
    }

    public function adminIconsDataAction() {
        $action = new \icons\actions\AdminIconsData();
        $action->setController($this);
        return $action->execute();
    }
}