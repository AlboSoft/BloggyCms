<?php

class PostAuthoringHelper {

    private static $blockSettings = null;

    private static $userGroups = null;

    private static function db() {
        if (class_exists('DatabaseRegistry') && DatabaseRegistry::getDb()) {
            return DatabaseRegistry::getDb();
        }

        return Database::getInstance();
    }

    public static function currentUserId() {
        return (int)($_SESSION['user_id'] ?? 0);
    }

    public static function isAdmin() {
        return class_exists('Auth') && Auth::isAdmin();
    }

    public static function currentUserGroups() {
        if (self::$userGroups !== null) {
            return self::$userGroups;
        }

        $userId = self::currentUserId();
        if ($userId <= 0) {
            return self::$userGroups = [];
        }

        try {
            $db = self::db();
            $rows = $db->fetchAll(
                "SELECT ug.id FROM user_groups ug
                 JOIN users_groups uug ON ug.id = uug.group_id
                 WHERE uug.user_id = ?",
                [$userId]
            );
            self::$userGroups = array_map('intval', array_column($rows, 'id'));
        } catch (\Throwable $e) {
            self::$userGroups = [];
        }

        return self::$userGroups;
    }

    public static function canCreatePosts() {
        if (self::isAdmin()) {
            return true;
        }

        $userId = self::currentUserId();
        if ($userId <= 0) {
            return false;
        }

        if (class_exists('UserBanHelper') && UserBanHelper::isBanned($userId)) {
            return false;
        }

        return class_exists('AuthHelper') && AuthHelper::can('post_create');
    }

    public static function canPublishWithoutModeration() {
        if (self::isAdmin()) {
            return true;
        }

        if (self::currentUserId() <= 0) {
            return false;
        }

        return class_exists('AuthHelper') && AuthHelper::can('post_create_no_moderations');
    }

    public static function canEditOwnPosts() {
        if (self::isAdmin()) {
            return true;
        }

        return class_exists('AuthHelper') && AuthHelper::can('post_edit_own');
    }

    public static function canDeleteOwnPosts() {
        if (self::isAdmin()) {
            return true;
        }

        return class_exists('AuthHelper') && AuthHelper::can('post_delete_own');
    }

    public static function canEditPost($post) {
        if (empty($post)) {
            return false;
        }

        if (self::isAdmin()) {
            return true;
        }

        $userId = self::currentUserId();

        return $userId > 0
            && (int)$post['user_id'] === $userId
            && self::canEditOwnPosts();
    }

    public static function canDeletePost($post) {
        if (empty($post)) {
            return false;
        }

        if (self::isAdmin()) {
            return true;
        }

        $userId = self::currentUserId();

        return $userId > 0
            && (int)$post['user_id'] === $userId
            && self::canDeleteOwnPosts();
    }

    public static function canUseCategory($category) {
        if (empty($category)) {
            return false;
        }

        if (self::isAdmin()) {
            return true;
        }

        $mode = $category['user_posts_mode'] ?? 'all';

        if ($mode === 'none') {
            return false;
        }

        if ($mode === 'groups') {
            $allowed = self::decodeGroupList($category['allowed_groups'] ?? null);

            if (empty($allowed)) {
                return false;
            }

            return (bool)array_intersect($allowed, self::currentUserGroups());
        }

        return true;
    }

    public static function filterCategories($categories) {
        if (!is_array($categories)) {
            return [];
        }

        return array_values(array_filter($categories, function ($category) {
            return self::canUseCategory($category);
        }));
    }

    public static function blockSettings() {
        if (self::$blockSettings !== null) {
            return self::$blockSettings;
        }

        self::$blockSettings = [];

        try {
            $rows = self::db()->fetchAll("SELECT * FROM post_block_settings");
            foreach ($rows as $row) {
                self::$blockSettings[$row['system_name']] = $row;
            }
        } catch (\Throwable $e) {
            self::$blockSettings = [];
        }

        return self::$blockSettings;
    }

    public static function canUseBlockOnFrontend($systemName) {
        if (self::isAdmin()) {
            return true;
        }

        $settings = self::blockSettings();
        $row = $settings[$systemName] ?? null;

        if ($row === null) {
            return true;
        }

        if (isset($row['allow_frontend']) && !(int)$row['allow_frontend']) {
            return false;
        }

        $groups = self::decodeGroupList($row['frontend_groups'] ?? null);

        if (!empty($groups)) {
            return (bool)array_intersect($groups, self::currentUserGroups());
        }

        return true;
    }

    public static function canUseFieldOnFrontend($field) {
        if (self::isAdmin()) {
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
            return (bool)array_intersect($groups, self::currentUserGroups());
        }

        return true;
    }

    public static function filterFields($fields) {
        if (!is_array($fields)) {
            return [];
        }

        return array_values(array_filter($fields, function ($field) {
            return self::canUseFieldOnFrontend($field);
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

    public static function resolveStatusOnCreate($requested) {
        if ($requested === 'publish') {
            return self::canPublishWithoutModeration() ? 'published' : 'pending';
        }

        return 'draft';
    }

    public static function resolveStatusOnUpdate($post, $requested) {
        $current = $post['status'] ?? 'draft';

        if ($requested === 'draft') {
            return $current === 'published' ? 'pending' : 'draft';
        }

        if (self::canPublishWithoutModeration()) {
            return 'published';
        }

        return in_array($current, ['published', 'pending'], true) ? 'pending' : 'pending';
    }

    public static function clearCache() {
        self::$blockSettings = null;
        self::$userGroups = null;
    }
}
