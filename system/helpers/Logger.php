<?php

class Logger {

    private static $logFile = __DIR__ . '/../../logs/app.log';

    public static function init() {
        $logDir = dirname(self::$logFile);
        if (!file_exists($logDir)) {
            mkdir($logDir, 0777, true);
        }
    }

    public static function log($message, $type = 'INFO') {
        self::init();

        $message = is_array($message) || is_object($message)
            ? print_r($message, true)
            : (string)$message;

        $logMessage = sprintf("[%s][%s] %s\n",
            date('Y-m-d H:i:s'),
            $type,
            $message
        );

        error_log($logMessage, 3, self::$logFile);
    }

    public static function error($message) {
        self::log($message, 'ERROR');
    }

    public static function debug($message) {
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            self::log($message, 'DEBUG');
        }
    }

    public static function info($message) {
        self::log($message, 'INFO');
    }
}