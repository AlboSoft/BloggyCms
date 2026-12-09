<?php

class UserModel implements ModelAPI {

    use APIAware;

    protected $allowedAPIMethods = [
        'authenticate',
        'authenticateByEmail',
        'getById',
        'getByUsername',
        'updatePassword',
        'getActiveUsers',
        'getTotalCount',
        'getAdmins',
        'getUserAchievements',
        'getUserUnlockedAchievements',
        'getAchievementById',
        'getAllAchievements',
        'getAchievementUsersPreview',
        'getAchievementUsers',
        'formatConditions',
        'getAllGroups',
        'getGroupById',
        'getUserGroups',
        'getUserGroupsWithDetails'
    ];

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function authenticate($username, $password) {
        $user = $this->db->fetch("SELECT * FROM users WHERE username = ?", [$username]);

        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }

        $user['is_admin'] = (bool)($user['is_admin'] ?? false);

        return $user;
    }

    public function getById($id) {
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$id]);

        if ($user) {
            $user['display_name'] = $user['display_name'] ?? '';
            $user['bio'] = $user['bio'] ?? '';
            $user['website'] = $user['website'] ?? '';
            $user['avatar'] = $user['avatar'] ?? 'default.jpg';
            $user['role'] = $user['role'] ?? 'user';
            $user['status'] = $user['status'] ?? 'active';

            if (empty($user['last_login'])) {
                $user['last_login'] = date('Y-m-d H:i:s');
            }
        }

        return $user;
    }

    public function updatePassword($id, $currentPassword, $newPassword) {
        $user = $this->getById($id);

        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return false;
        }

        return $this->update($id, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }

    public function getAllWithFilters($role = null, $status = null) {
        $sql = "SELECT * FROM users WHERE 1=1";
        $params = [];

        if ($role) {
            $sql .= " AND role = ?";
            $params[] = $role;
        }

        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function getByUsername($username) {
        return $this->db->fetch(
            "SELECT * FROM users WHERE username = ?",
            [$username]
        );
    }

    public function getByEmail($email) {
        return $this->db->fetch(
            "SELECT * FROM users WHERE email = ?",
            [$email]
        );
    }

    public function create($data) {
        if (!isset($data['is_admin'])) {
            $data['is_admin'] = 0;
        }

        if (isset($data['role'])) {
            unset($data['role']);
        }

        $fields = [];
        $placeholders = [];
        $values = [];

        foreach ($data as $field => $value) {
            $fields[] = $field;
            $placeholders[] = '?';
            $values[] = $value;
        }

        $sql = "INSERT INTO users (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";

        $this->db->query($sql, $values);
        $userId = $this->db->lastInsertId();

        $this->addUserToDefaultGroup($userId);

        try {
            $notificationModel = new \NotificationModel($this->db);
            $notificationModel->addNewUserNotification($userId, $data);
        } catch (\Exception $e) {
            error_log('Failed to send user registration notification: ' . $e->getMessage());
        }

        return $userId;
    }

    public function update($id, $data) {
        if ($id == 1 && isset($data['is_admin']) && $data['is_admin'] != 1) {
            unset($data['is_admin']);
        }
        if ($id == 1 && isset($data['status']) && $data['status'] === 'banned') {
            $data['status'] = 'active';
        }
        if (!empty($data['is_admin']) && isset($data['status']) && $data['status'] === 'banned') {
            $data['status'] = 'active';
        }

        if (method_exists($this->db, 'update')) {
            $validFields = ['display_name', 'email', 'website', 'bio', 'avatar', 'password', 'username', 'status', 'last_login', 'last_admin_ip', 'is_admin', 'profile_hide_members', 'profile_hide_guests', 'cover_image', 'cover_x', 'cover_y', 'cover_zoom'];
            $filteredData = array_intersect_key($data, array_flip($validFields));

            if (empty($filteredData)) {
                return true;
            }

            $result = $this->db->update('users', $filteredData, ['id' => $id]);

            return $result !== false;

        } else {
            $fields = [];
            $values = [];

            $allowedFields = ['display_name', 'email', 'website', 'bio', 'avatar', 'password', 'username', 'status', 'last_login', 'last_admin_ip', 'is_admin', 'profile_hide_members', 'profile_hide_guests', 'cover_image', 'cover_x', 'cover_y', 'cover_zoom'];

            foreach ($data as $field => $value) {
                if (in_array($field, $allowedFields)) {
                    $fields[] = "{$field} = ?";
                    $values[] = $value;
                }
            }

            if (empty($fields)) {
                return true;
            }

            $values[] = $id;

            $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
            $stmt = $this->db->query($sql, $values);

            return $stmt !== false;
        }
    }

    public function delete($id) {
        try {

            if ($id == 1) {
                throw new Exception('Нельзя удалить главного администратора системы');
            }

            $user = $this->getById($id);

            if (!$user) {
                throw new Exception('Пользователь не найден');
            }

            if ($user['is_admin'] == 1) {
                $adminsCount = $this->db->fetchValue("SELECT COUNT(*) FROM users WHERE is_admin = 1");
                if ($adminsCount <= 1) {
                    throw new Exception('Нельзя удалить единственного администратора');
                }
            }

            $this->db->query("START TRANSACTION");
            $this->db->query("DELETE FROM users_groups WHERE user_id = ?", [$id]);
            $this->db->query("DELETE FROM user_achievements_data WHERE user_id = ?", [$id]);
            $this->db->query("DELETE FROM password_resets WHERE user_id = ?", [$id]);
            $this->db->query("UPDATE posts SET user_id = NULL WHERE user_id = ?", [$id]);
            $this->db->query("UPDATE comments SET user_id = NULL WHERE user_id = ?", [$id]);
            $result = $this->db->query("DELETE FROM users WHERE id = ?", [$id]);
            $this->db->query("COMMIT");

            return $result !== false;

        } catch (\Throwable $e) {
            try {
                $this->db->query("ROLLBACK");
            } catch (\Throwable $rollbackError) {

            }
            throw $e;
        }
    }

    public function getTotalCount() {
        $result = $this->db->fetch("SELECT COUNT(*) as count FROM users");
        return $result['count'] ?? 0;
    }

    public function getAdmins() {
        return $this->db->fetchAll("SELECT * FROM users WHERE is_admin = 1 ORDER BY username");
    }

    public function getActiveUsers($includeBanned = false) {
        if ($includeBanned) {
            return $this->db->fetchAll("
                SELECT * FROM users
                ORDER BY created_at DESC
            ");
        }

        return $this->db->fetchAll("
            SELECT * FROM users 
            WHERE status = 'active' 
            ORDER BY created_at DESC
        ");
    }

    public function authenticateByEmail($email, $password) {
        $user = $this->db->fetch("SELECT * FROM users WHERE email = ?", [$email]);

        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }

        return $user;
    }

    public function getAllGroups() {
        return $this->db->fetchAll("SELECT * FROM user_groups ORDER BY name");
    }

    public function getGroupById($id) {
        return $this->db->fetch("SELECT * FROM user_groups WHERE id = ?", [$id]);
    }

    public function createGroup($data) {
        if (!empty($data['is_default'])) {
            $this->db->query("UPDATE user_groups SET is_default = 0");
        }
        return $this->db->insert('user_groups', $data);
    }

    public function updateGroup($id, $data) {
        if (!empty($data['is_default'])) {
            $this->db->query("UPDATE user_groups SET is_default = 0");
        }
        return $this->db->update('user_groups', $data, ['id' => $id]);
    }

    public function deleteGroup($id) {
        $this->db->query("DELETE FROM users_groups WHERE group_id = ?", [$id]);
        $this->db->query("DELETE FROM group_permissions WHERE group_id = ?", [$id]);
        return $this->db->query("DELETE FROM user_groups WHERE id = ?", [$id]);
    }

    public function getGroupPermissions($groupId) {
        $permissions = $this->db->fetchAll("
            SELECT permission_key 
            FROM group_permissions 
            WHERE group_id = ?
        ", [$groupId]);

        return array_column($permissions, 'permission_key');
    }

    public function updateGroupPermissions($groupId, $permissions) {
        $this->db->query("DELETE FROM group_permissions WHERE group_id = ?", [$groupId]);

        foreach ($permissions as $permission) {
            $this->db->insert('group_permissions', [
                'group_id' => $groupId,
                'permission_key' => $permission
            ]);
        }

        return true;
    }

    public function getUsersWithGroups($filters = []) {
        $sql = "
            SELECT 
                u.*,
                GROUP_CONCAT(DISTINCT ug.id) as group_ids,
                GROUP_CONCAT(DISTINCT ug.name) as group_names
            FROM users u
            LEFT JOIN users_groups uug ON u.id = uug.user_id
            LEFT JOIN user_groups ug ON uug.group_id = ug.id
            WHERE 1=1
        ";

        $params = [];

        if (!empty($filters['role'])) {
            $sql .= " AND u.role = ?";
            $params[] = $filters['role'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND u.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['group'])) {
            $sql .= " AND ug.id = ?";
            $params[] = $filters['group'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.display_name LIKE ?)";
            $searchTerm = "%{$filters['search']}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if (!empty($filters['reg_mode'])) {
            if ($filters['reg_mode'] === 'day' && !empty($filters['reg_date'])) {
                $sql .= " AND DATE(u.created_at) = ?";
                $params[] = $filters['reg_date'];
            } elseif ($filters['reg_mode'] === 'period') {
                if (!empty($filters['reg_date_from'])) {
                    $sql .= " AND DATE(u.created_at) >= ?";
                    $params[] = $filters['reg_date_from'];
                }
                if (!empty($filters['reg_date_to'])) {
                    $sql .= " AND DATE(u.created_at) <= ?";
                    $params[] = $filters['reg_date_to'];
                }
            }
        }

        $sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

        $users = $this->db->fetchAll($sql, $params);

        foreach ($users as &$user) {
            $user['groups'] = [];
            if (!empty($user['group_names'])) {
                $groupNames = explode(',', $user['group_names']);
                $groupIds = explode(',', $user['group_ids']);

                foreach ($groupNames as $index => $name) {
                    if (!empty($name) && isset($groupIds[$index])) {
                        $user['groups'][] = [
                            'id' => $groupIds[$index],
                            'name' => $name
                        ];
                    }
                }
            }

            unset($user['group_names'], $user['group_ids']);
        }

        return $users;
    }

    public function getDefaultGroup() {
        $group = $this->db->fetch("SELECT * FROM user_groups WHERE is_default = 1 LIMIT 1");

        return $group;
    }

    public function updateUserGroups($userId, $groupIds) {
        $this->db->query("DELETE FROM users_groups WHERE user_id = ?", [$userId]);

        foreach ($groupIds as $groupId) {
            $this->db->insert('users_groups', [
                'user_id' => $userId,
                'group_id' => $groupId
            ]);
        }

        return true;
    }

    public function getUserGroups($userId) {
        $groups = $this->db->fetchAll("
            SELECT ug.id 
            FROM user_groups ug
            JOIN users_groups uug ON ug.id = uug.group_id
            WHERE uug.user_id = ?
        ", [$userId]);

        return array_column($groups, 'id');
    }

    public function addUserToDefaultGroup($userId) {
        try {

            $defaultGroup = $this->getDefaultGroup();

            if ($defaultGroup) {
                $existing = $this->db->fetch(
                    "SELECT id FROM users_groups WHERE user_id = ? AND group_id = ?",
                    [$userId, $defaultGroup['id']]
                );

                if (!$existing) {
                    $result = $this->db->insert('users_groups', [
                        'user_id' => $userId,
                        'group_id' => $defaultGroup['id']
                    ]);

                    return true;
                }
            }

            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getUserGroupsWithDetails($userId) {
        try {
            return $this->db->fetchAll(
                "SELECT g.* 
                FROM user_groups g 
                INNER JOIN users_groups ug ON g.id = ug.group_id 
                WHERE ug.user_id = ?
                ORDER BY g.name",
                [$userId]
            );
        } catch (Exception $e) {
            return [];
        }
    }

    public function updateLastAdminIP($userId, $ip) {
        return $this->db->query(
            "UPDATE users SET last_admin_ip = ? WHERE id = ?",
            [$ip, $userId]
        );
    }

    public function getLastAdminIP($username) {
        $user = $this->getByUsername($username);
        return $user['last_admin_ip'] ?? null;
    }

    public function getUserGroupIds($userId) {
        try {
            $result = $this->db->fetchAll(
                "SELECT group_id FROM users_groups WHERE user_id = ?",
                [$userId]
            );

            return array_column($result, 'group_id');
        } catch (Exception $e) {
            return [];
        }
    }

    public function getAchievementsTable() {
        return 'user_achievements';
    }

    public function getAchievementConditionsTable() {
        return 'achievement_conditions';
    }

    public function getAchievementsConfigTable() {
        return 'achievements_config';
    }

    public function getAchievementsUserTable() {
        return 'user_achievements_data';
    }

    public function getAllAchievements($filters = []) {
        $sql = "SELECT ua.*, 
                COUNT(DISTINCT uad.user_id) as unlocked_count
                FROM user_achievements ua
                LEFT JOIN user_achievements_data uad ON ua.id = uad.achievement_id AND uad.is_unlocked = 1
                WHERE 1=1";

        $params = [];

        if (!empty($filters['type'])) {
            $sql .= " AND ua.type = ?";
            $params[] = $filters['type'];
        }

        if (!empty($filters['active'])) {
            $sql .= " AND ua.is_active = 1";
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (ua.name LIKE ? OR ua.description LIKE ?)";
            $searchTerm = "%{$filters['search']}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $sql .= " GROUP BY ua.id ORDER BY ua.priority DESC, ua.name ASC";

        $achievements = $this->db->fetchAll($sql, $params);

        foreach ($achievements as &$achievement) {
            $achievement['conditions'] = $this->getAchievementConditions($achievement['id']);
        }

        return $achievements;
    }

    public function getAchievementById($id) {
        $achievement = $this->db->fetch(
            "SELECT * FROM user_achievements WHERE id = ?",
            [$id]
        );

        if ($achievement) {
            $achievement['conditions'] = $this->getAchievementConditions($id);
            $achievement['user_count'] = $this->getAchievementUnlockedCount($id);
        }

        return $achievement;
    }

    public function getAchievementConditions($achievementId) {
        return $this->db->fetchAll(
            "SELECT * FROM achievement_conditions WHERE achievement_id = ? ORDER BY id",
            [$achievementId]
        );
    }

    public function createAchievement($data) {
        $achievementData = [
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'type' => $data['type'] ?? 'auto',
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
            'priority' => $data['priority'] ?? 0
        ];

        if (!empty($data['image'])) {
            $achievementData['image'] = $data['image'];
        }

        $columns = array_keys($achievementData);
        $placeholders = array_fill(0, count($columns), '?');
        $values = array_values($achievementData);

        $sql = "INSERT INTO user_achievements (" . implode(', ', $columns) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";

        $this->db->query($sql, $values);
        $achievementId = $this->db->lastInsertId();

        if (!empty($data['conditions']) && is_array($data['conditions'])) {
            foreach ($data['conditions'] as $condition) {
                if (!empty($condition['type']) && !empty($condition['operator']) && isset($condition['value'])) {
                    $this->db->query(
                        "INSERT INTO achievement_conditions (achievement_id, condition_type, operator, value) 
                        VALUES (?, ?, ?, ?)",
                        [$achievementId, $condition['type'], $condition['operator'], $condition['value']]
                    );
                }
            }
        }

        return $achievementId;
    }

    public function updateAchievement($id, $data) {
        $achievementData = [
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'type' => $data['type'] ?? 'auto',
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
            'priority' => $data['priority'] ?? 0
        ];

        if (!empty($data['image'])) {
            $achievementData['image'] = $data['image'];
        } elseif (isset($data['remove_image']) && $data['remove_image']) {
            $achievementData['image'] = null;
        }

        $fields = [];
        $values = [];

        foreach ($achievementData as $field => $value) {
            $fields[] = "$field = ?";
            $values[] = $value;
        }

        $values[] = $id;

        $sql = "UPDATE user_achievements SET " . implode(', ', $fields) . " WHERE id = ?";
        $updated = $this->db->query($sql, $values);

        if (isset($data['conditions']) && is_array($data['conditions'])) {
            $this->db->query("DELETE FROM achievement_conditions WHERE achievement_id = ?", [$id]);

            foreach ($data['conditions'] as $condition) {
                if (!empty($condition['type']) && !empty($condition['operator']) && isset($condition['value'])) {
                    $this->db->query(
                        "INSERT INTO achievement_conditions (achievement_id, condition_type, operator, value) 
                        VALUES (?, ?, ?, ?)",
                        [$id, $condition['type'], $condition['operator'], $condition['value']]
                    );
                }
            }
        }

        return $updated;
    }

    public function deleteAchievement($id) {
        $tables = $this->db->fetchAll("SHOW TABLES LIKE 'achievement_rewards'");

        $this->db->query("DELETE FROM user_achievements_data WHERE achievement_id = ?", [$id]);
        $this->db->query("DELETE FROM achievement_conditions WHERE achievement_id = ?", [$id]);

        if (!empty($tables)) {
            $this->db->query("DELETE FROM achievement_rewards WHERE achievement_id = ?", [$id]);
        }

        return $this->db->query("DELETE FROM user_achievements WHERE id = ?", [$id]);
    }

    public function getUserAchievements($userId) {
        $sql = "SELECT ua.*, uad.progress, uad.max_value, uad.is_unlocked, uad.unlocked_at
                FROM user_achievements ua
                LEFT JOIN user_achievements_data uad ON ua.id = uad.achievement_id AND uad.user_id = ?
                WHERE ua.is_active = 1
                ORDER BY ua.priority DESC, ua.name ASC";

        $achievements = $this->db->fetchAll($sql, [$userId]);

        foreach ($achievements as &$achievement) {
            if ($achievement['progress'] === null) {
                $this->initUserAchievement($userId, $achievement['id']);
                $achievement['progress'] = 0;
                $achievement['max_value'] = 100;
                $achievement['is_unlocked'] = 0;
                $achievement['unlocked_at'] = null;
            }
        }

        return $achievements;
    }

    public function initUserAchievement($userId, $achievementId) {
        $exists = $this->db->fetch(
            "SELECT id FROM user_achievements_data WHERE user_id = ? AND achievement_id = ?",
            [$userId, $achievementId]
        );

        if (!$exists) {
            $this->db->query(
                "INSERT INTO user_achievements_data (user_id, achievement_id, progress, max_value, is_unlocked) 
                VALUES (?, ?, 0, 100, 0)",
                [$userId, $achievementId]
            );
        }
    }

    public function updateUserAchievementProgress($userId, $achievementId, $progress) {
        $data = $this->db->fetch(
            "SELECT * FROM user_achievements_data WHERE user_id = ? AND achievement_id = ?",
            [$userId, $achievementId]
        );

        if (!$data) {
            $this->initUserAchievement($userId, $achievementId);
            $data = ['progress' => 0, 'is_unlocked' => 0];
        }

        $newProgress = max($data['progress'], $progress);
        $this->db->query(
            "UPDATE user_achievements_data SET progress = ?, updated_at = NOW() 
            WHERE user_id = ? AND achievement_id = ?",
            [$newProgress, $userId, $achievementId]
        );

        $achievement = $this->getAchievementById($achievementId);
        if ($achievement && $this->checkAchievementConditions($userId, $achievementId)) {
            $this->unlockAchievement($userId, $achievementId);
        }

        return $newProgress;
    }

    public function checkAchievementConditions($userId, $achievementId) {
        $achievement = $this->getAchievementById($achievementId);
        if (!$achievement || $achievement['type'] !== 'auto') {
            return false;
        }

        $conditions = $achievement['conditions'];
        if (empty($conditions)) {
            return false;
        }

        $this->initUserAchievement($userId, $achievementId);

        foreach ($conditions as $condition) {
            $userValue = $this->getUserStatValue($userId, $condition['condition_type']);

            $this->updateUserAchievementProgress($userId, $achievementId, $userValue);

            if (!$this->evaluateCondition($userValue, $condition['operator'], $condition['value'])) {
                return false;
            }
        }

        return true;
    }

    public function getUserStatValue($userId, $statType) {
        $user = $this->getById($userId);
        if (!$user) {
            return 0;
        }

        switch ($statType) {
            case 'registration_days':
                if ($user && $user['created_at']) {
                    try {
                        $regDate = new DateTime($user['created_at']);
                        $now = new DateTime();
                        $interval = $regDate->diff($now);
                        $days = (int)$interval->days;
                        return $days;
                    } catch (Exception $e) {
                        return 0;
                    }
                }
                return 0;

            case 'posts_count':
                $result = $this->db->fetch(
                    "SELECT COUNT(*) as count FROM posts WHERE user_id = ? AND status = 'published'",
                    [$userId]
                );
                return (int)($result['count'] ?? 0);

            case 'comments_count':
                $result = $this->db->fetch(
                    "SELECT COUNT(*) as count FROM comments WHERE user_id = ? AND status = 'approved'",
                    [$userId]
                );
                $count = (int)($result['count'] ?? 0);
                return $count;

            case 'likes_count':
                $result = $this->db->fetch(
                    "SELECT COUNT(*) as count FROM post_likes WHERE user_id = ?",
                    [$userId]
                );
                $count = (int)($result['count'] ?? 0);
                return $count;

            case 'bookmarks_count':
                $result = $this->db->fetch(
                    "SELECT COUNT(*) as count FROM bookmarks WHERE user_id = ?",
                    [$userId]
                );
                $count = (int)($result['count'] ?? 0);
                return $count;

            case 'login_days':
                $daysCount = 0;
                try {
                    $prefix = method_exists($this->db, 'getPrefix') ? $this->db->getPrefix() : '';
                    $hasDaysTable = $this->db->fetch("SHOW TABLES LIKE ?", [$prefix . 'user_login_days']);
                    if ($hasDaysTable) {
                        $resDays = $this->db->fetch(
                            "SELECT COUNT(DISTINCT login_date) as count FROM user_login_days WHERE user_id = ?",
                            [$userId]
                        );
                        $daysCount = (int)($resDays['count'] ?? 0);
                    }
                } catch (\Throwable $e) {}
                $result = $this->db->fetch(
                    "SELECT CASE WHEN last_login IS NOT NULL THEN 1 ELSE 0 END as count FROM users WHERE id = ?",
                    [$userId]
                );
                $fallbackCount = (int)($result['count'] ?? 0);
                return max($daysCount, $fallbackCount);

            default:
                return 0;
        }
    }

    public function evaluateCondition($value, $operator, $expected) {
        if (is_numeric($expected)) {
            $expected = (float)$expected;
            $value = (float)$value;
        }

        switch ($operator) {
            case '>': return $value > $expected;
            case '<': return $value < $expected;
            case '=': return $value == $expected;
            case '>=': return $value >= $expected;
            case '<=': return $value <= $expected;
            case '!=': return $value != $expected;
            default: return false;
        }
    }

    public function unlockAchievement($userId, $achievementId) {
        $data = $this->db->fetch(
            "SELECT is_unlocked FROM user_achievements_data WHERE user_id = ? AND achievement_id = ?",
            [$userId, $achievementId]
        );

        if ($data && $data['is_unlocked']) {
            return true;
        }

        $this->db->query(
            "UPDATE user_achievements_data SET is_unlocked = 1, unlocked_at = NOW(), updated_at = NOW() 
            WHERE user_id = ? AND achievement_id = ?",
            [$userId, $achievementId]
        );

        $achievement = $this->getAchievementById($achievementId);
        $this->triggerAchievementUnlocked($userId, $achievement);

        return true;
    }

    public function lockAchievement($userId, $achievementId) {
        return $this->db->update('user_achievements_data', [
            'is_unlocked' => 0,
            'unlocked_at' => null
        ], ['user_id' => $userId, 'achievement_id' => $achievementId]);
    }

    public function assignAchievementToUser($userId, $achievementId) {
        $this->initUserAchievement($userId, $achievementId);

        return $this->unlockAchievement($userId, $achievementId);
    }

    public function removeAchievementFromUser($userId, $achievementId) {
        return $this->lockAchievement($userId, $achievementId);
    }

    public function getAchievementUnlockedCount($achievementId) {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM user_achievements_data 
            WHERE achievement_id = ? AND is_unlocked = 1",
            [$achievementId]
        );
        return $result['count'] ?? 0;
    }

    public function getUserUnlockedAchievements($userId) {
        return $this->db->fetchAll(
            "SELECT ua.*, uad.unlocked_at 
            FROM user_achievements ua
            JOIN user_achievements_data uad ON ua.id = uad.achievement_id
            WHERE uad.user_id = ? AND uad.is_unlocked = 1
            ORDER BY uad.unlocked_at DESC",
            [$userId]
        );
    }

    public function triggerAchievementUnlocked($userId, $achievement) {
        if (empty($achievement) || !class_exists('NotificationModel')) {
            return true;
        }

        try {
            (new \NotificationModel($this->db))->notifyAchievementUnlocked((int)$userId, $achievement);
        } catch (\Throwable $e) {
        }

        return true;
    }

    public function updateUserStats($userId, $statType) {
        $achievements = $this->db->fetchAll(
            "SELECT id FROM user_achievements WHERE type = 'auto' AND is_active = 1"
        );

        foreach ($achievements as $achievement) {
            if ($this->checkAchievementConditions($userId, $achievement['id'])) {
                $this->unlockAchievement($userId, $achievement['id']);
            }
        }

        return true;
    }

    public function getAchievementUsersPreview($achievementId, $limit = 5) {
        return $this->db->fetchAll("
            SELECT u.id, u.username, u.display_name, u.avatar, uad.unlocked_at
            FROM users u
            INNER JOIN user_achievements_data uad ON u.id = uad.user_id
            WHERE uad.achievement_id = ? AND uad.is_unlocked = 1
            ORDER BY uad.unlocked_at DESC
            LIMIT ?
        ", [$achievementId, $limit]);
    }

    public function getAchievementUsers($achievementId, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        $users = $this->db->fetchAll("
            SELECT u.id, u.username, u.display_name, u.avatar, uad.unlocked_at
            FROM users u
            INNER JOIN user_achievements_data uad ON u.id = uad.user_id
            WHERE uad.achievement_id = ? AND uad.is_unlocked = 1
            ORDER BY uad.unlocked_at DESC
            LIMIT ? OFFSET ?
        ", [$achievementId, $perPage, $offset]);

        $total = $this->db->fetch("
            SELECT COUNT(*) as count
            FROM user_achievements_data
            WHERE achievement_id = ? AND is_unlocked = 1
        ", [$achievementId]);

        return [
            'users' => $users,
            'total' => $total['count'] ?? 0,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil(($total['count'] ?? 0) / $perPage)
        ];
    }

    public function getTotalUsersCount() {
        $result = $this->db->fetch("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
        return $result['count'] ?? 0;
    }

    public function getTotalUnlockedAchievements() {
        $result = $this->db->fetch("
            SELECT COUNT(DISTINCT user_id, achievement_id) as count 
            FROM user_achievements_data 
            WHERE is_unlocked = 1
        ");
        return $result['count'] ?? 0;
    }

    public function formatConditions($conditions) {
        $formatted = [];
        $conditionTypes = [
            'registration_days' => 'Дней с регистрации',
            'comments_count' => 'Комментариев',
            'likes_count' => 'Лайков',
            'bookmarks_count' => 'Закладок',
            'login_days' => 'Дней входа'
        ];

        $operators = [
            '>' => 'больше',
            '<' => 'меньше',
            '=' => 'равно',
            '>=' => 'больше или равно',
            '<=' => 'меньше или равно',
            '!=' => 'не равно'
        ];

        foreach ($conditions as $condition) {
            $type = $conditionTypes[$condition['condition_type']] ?? $condition['condition_type'];
            $operator = $operators[$condition['operator']] ?? $condition['operator'];
            $value = $condition['value'];

            $formatted[] = "$type $operator $value";
        }

        return $formatted;
    }

    public function userHasAchievement($userId, $achievementId) {
        $result = $this->db->fetch(
            "SELECT is_unlocked FROM user_achievements_data 
            WHERE user_id = ? AND achievement_id = ?",
            [$userId, $achievementId]
        );
        return $result && $result['is_unlocked'];
    }

    public function getLastAchievement($userId) {
        $sql = "SELECT ua.*, uad.unlocked_at 
                FROM user_achievements ua
                JOIN user_achievements_data uad ON ua.id = uad.achievement_id
                WHERE uad.user_id = ? 
                AND uad.is_unlocked = 1
                ORDER BY uad.unlocked_at DESC 
                LIMIT 1";

        $achievement = $this->db->fetch($sql, [$userId]);

        if ($achievement) {
            $achievement['unlocked_formatted'] = date('d.m.Y H:i', strtotime($achievement['unlocked_at']));
            $achievement['tooltip_text'] = sprintf(
                LANG_USER_MODEL_ACHIEVEMENT_TOOLTIP,
                $achievement['name'],
                $achievement['unlocked_formatted']
            );
        }

        return $achievement;
    }

    public static function isShowLastAchievementEnabled() {
        return (bool)\SettingsHelper::get('controller_users', 'show_last_achievement', true);
    }

}