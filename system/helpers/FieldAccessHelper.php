<?php

class FieldAccessHelper {

    private static $viewerGroups = null;

    private static function db() {
        if (class_exists('DatabaseRegistry') && DatabaseRegistry::getDb()) {
            return DatabaseRegistry::getDb();
        }

        return Database::getInstance();
    }

    public static function viewerGroups() {
        if (self::$viewerGroups !== null) {
            return self::$viewerGroups;
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            return self::$viewerGroups = [];
        }

        try {
            $rows = self::db()->fetchAll(
                "SELECT group_id FROM users_groups WHERE user_id = ?",
                [$userId]
            );
            self::$viewerGroups = array_map('intval', array_column($rows, 'group_id'));
        } catch (\Throwable $e) {
            self::$viewerGroups = [];
        }

        return self::$viewerGroups;
    }

    public static function clearCache() {
        self::$viewerGroups = null;
    }

    public static function canViewUserField($field) {
        if (class_exists('Auth') && Auth::isAdmin()) {
            return true;
        }

        $config = $field['config'] ?? [];

        if (is_string($config)) {
            $config = json_decode($config, true) ?: [];
        }

        if (!is_array($config)) {
            $config = [];
        }

        if (array_key_exists('frontend_allowed', $config) && empty($config['frontend_allowed'])) {
            return false;
        }

        $groups = self::decodeGroupList($config['frontend_groups'] ?? null);

        if (!empty($groups)) {
            return (bool)array_intersect($groups, self::viewerGroups());
        }

        return true;
    }

    public static function filterUserFields($fields) {
        if (!is_array($fields)) {
            return [];
        }

        return array_values(array_filter($fields, function ($field) {
            return self::canViewUserField($field);
        }));
    }

    public static function decodeGroupList($value) {
        if (is_array($value)) {
            return array_map('intval', $value);
        }

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return array_map('intval', $decoded);
            }
        }

        return [];
    }
}
