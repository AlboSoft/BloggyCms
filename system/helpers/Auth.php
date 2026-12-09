<?php

class Auth {

    private static $db = null;

    private static $userCache = [];

    public static function init($db) {
        self::$db = $db;
    }

    public static function getUser() {

        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $userId = $_SESSION['user_id'];

        if (isset(self::$userCache[$userId])) {
            return self::$userCache[$userId];
        }

        if (!self::$db) {
            self::$db = $GLOBALS['db'] ?? null;

            if (!self::$db && isset($GLOBALS['app']) && isset($GLOBALS['app']->db)) {
                self::$db = $GLOBALS['app']->db;
            }
        }

        if (self::$db) {
            $userModel = new UserModel(self::$db);
            $user = $userModel->getById($userId);

            if ($user) {
                self::$userCache[$userId] = $user;
                return $user;
            }
        }

        return null;
    }

    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public static function isAdmin() {
        $user = self::getUser();
        return $user && (!empty($user['is_admin']) || $user['role'] === 'admin');
    }

    public static function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    public static function getUsername() {
        $user = self::getUser();
        return $user['username'] ?? null;
    }

    public static function getDisplayName() {
        $user = self::getUser();
        return $user['display_name'] ?? $user['username'] ?? LANG_HELPER_AUTH_DEFAULT_DISPLAY_NAME;
    }

    public static function getAvatar() {
        $user = self::getUser();
        if ($user && !empty($user['avatar'])) {
            return BlockImageHelper::getImageUrl($user['avatar']);
        }
        return BASE_URL . '/assets/img/avatar/01.jpg';
    }
}