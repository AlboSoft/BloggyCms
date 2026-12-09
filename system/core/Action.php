<?php

abstract class Action {

    protected $db;

    protected $params;

    public function __construct($db, $params = []) {
        $this->db = $db;
        $this->params = $params;
    }

    abstract public function execute();
}