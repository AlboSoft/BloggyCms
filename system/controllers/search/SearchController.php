<?php

class SearchController extends Controller {

    private $searchModel;

    public function __construct($db) {
        parent::__construct($db);
        $this->searchModel = new SearchModel($db);
    }

    public function indexAction() {
        $action = new \search\actions\Index($this->db);
        $action->setController($this);
        return $action->execute();
    }
}