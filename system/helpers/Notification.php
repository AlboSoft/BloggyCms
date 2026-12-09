<?php

class Notification {

    public static function success($message) {
        $_SESSION['toast'] = [
            'type' => 'success',
            'message' => $message
        ];
    }

    public static function error($message) {
        $_SESSION['toast'] = [
            'type' => 'danger',
            'message' => $message
        ];
    }

    public static function warning($message) {
        $_SESSION['toast'] = [
            'type' => 'warning',
            'message' => $message
        ];
    }

    public static function info($message) {
        $_SESSION['toast'] = [
            'type' => 'info',
            'message' => $message
        ];
    }
}