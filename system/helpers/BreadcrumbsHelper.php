<?php

class BreadcrumbsHelper {

    private static $instance = null;

    public static function setManager($manager) {
        self::$instance = $manager;
    }

    public static function getManager() {
        return self::$instance;
    }
}