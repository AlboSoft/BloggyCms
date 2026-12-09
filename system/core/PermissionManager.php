<?php

class PermissionManager {

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function loadAllPermissions() {
        $permissions = [];
        $controllersPath = CONTROLLERS_PATH;

        foreach ((glob($controllersPath . '/*/permissions.php') ?: []) as $file) {
            $controllerPermissions = include $file;
            $controllerName = basename(dirname($file));
            $permissions[$controllerName] = $controllerPermissions;
        }

        return $permissions;
    }

    public function can($userId, $permissionKey) {
        $sql = "SELECT COUNT(*) FROM users_groups ug
                JOIN group_permissions gp ON ug.group_id = gp.group_id
                WHERE ug.user_id = ? AND gp.permission_key = ?";

        return $this->db->fetchValue($sql, [$userId, $permissionKey]) > 0;
    }

    public function userCan($permissionKey) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        return $this->can($_SESSION['user_id'], $permissionKey);
    }
}