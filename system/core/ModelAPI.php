<?php
interface ModelAPI {

    public static function getModelInfo();

    public function getAPIMethods();

    public function callAPI($method, $args);
}