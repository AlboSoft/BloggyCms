<?php

class DatabaseRegistry {

    private static $instance;

    private $db;

    private function __construct() {}

    public static function init($db) {
        self::getInstance()->db = $db;
    }

    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function getDb() {
        return self::getInstance()->db;
    }
}