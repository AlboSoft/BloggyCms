<?php

abstract class Middleware {

    protected $db;

    protected $routeParams;

    public function __construct($db = null, $routeParams = []) {
        $this->db = $db;
        $this->routeParams = $routeParams;
    }

    public function setRouteParams(array $routeParams): void {
        $this->routeParams = $routeParams;
    }

    abstract public function handle(): bool;

    protected function redirect($url, $message = null) {
        if ($message) {
            \Notification::error($message);
        }
        header('Location: ' . $url);
        exit;
    }

    protected function jsonError($message, $statusCode = 403) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $message
        ]);
        exit;
    }
}