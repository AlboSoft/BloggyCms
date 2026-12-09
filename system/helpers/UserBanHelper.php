<?php

class UserBanHelper {

    private static $cache = [];

    private static function db() {
        if (class_exists('DatabaseRegistry') && DatabaseRegistry::getDb()) {
            return DatabaseRegistry::getDb();
        }

        return Database::getInstance();
    }

    public static function getActiveBan($userId) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return null;
        }

        if (array_key_exists($userId, self::$cache)) {
            return self::$cache[$userId];
        }

        self::$cache[$userId] = null;

        try {
            $db = self::db();

            $ban = $db->fetch(
                "SELECT * FROM user_bans
                 WHERE user_id = ? AND lifted_at IS NULL
                 ORDER BY id DESC LIMIT 1",
                [$userId]
            );

            if (!$ban) {
                return null;
            }

            if (!empty($ban['expires_at']) && strtotime($ban['expires_at']) <= time()) {
                self::lift($userId, null, true);
                self::$cache[$userId] = null;
                return null;
            }

            self::$cache[$userId] = $ban;
            return $ban;

        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function isBanned($userId) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return false;
        }

        if (self::getActiveBan($userId) !== null) {
            return true;
        }

        try {
            $user = self::db()->fetch("SELECT status FROM users WHERE id = ?", [$userId]);
            return !empty($user['status']) && $user['status'] === 'banned';
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function isLoginAllowed($userId) {
        $ban = self::getActiveBan((int)$userId);
        return !empty($ban['allow_login']);
    }

    public static function isCurrentUserBanned() {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        return $userId > 0 && self::isBanned($userId);
    }

    public static function ban($userId, $reason, $expiresAt = null, $bannedBy = null, $allowLogin = false) {
        $userId = (int)$userId;
        $reason = trim((string)$reason);

        if ($userId <= 0) {
            return [false, LANG_USERBANHELPER_ERROR_USER_NOT_FOUND];
        }

        if ($reason === '') {
            return [false, LANG_USERBANHELPER_ERROR_REASON_REQUIRED];
        }

        try {
            $db = self::db();

            $user = $db->fetch("SELECT id, status, is_admin FROM users WHERE id = ?", [$userId]);
            if (!$user) {
                return [false, LANG_USERBANHELPER_ERROR_USER_NOT_FOUND];
            }

            if (!empty($user['is_admin']) && (int)$user['id'] === 1) {
                return [false, LANG_USERBANHELPER_ERROR_MAIN_ADMIN];
            }

            if ($expiresAt !== null) {
                $timestamp = strtotime($expiresAt);
                if ($timestamp === false || $timestamp <= time()) {
                    return [false, LANG_USERBANHELPER_ERROR_EXPIRES];
                }
                $expiresAt = date('Y-m-d H:i:s', $timestamp);
            }

            self::lift($userId, $bannedBy, true);

            $db->query(
                "INSERT INTO user_bans (user_id, reason, banned_by, created_at, expires_at, allow_login) VALUES (?, ?, ?, NOW(), ?, ?)",
                [$userId, $reason, $bannedBy !== null ? (int)$bannedBy : null, $expiresAt, $allowLogin ? 1 : 0]
            );

            $db->query("UPDATE users SET status = 'banned' WHERE id = ?", [$userId]);

            self::$cache[$userId] = null;

            if (class_exists('NotificationModel')) {
                try {
                    $adminName = '';
                    if ($bannedBy !== null) {
                        $admin = $db->fetch("SELECT display_name, username FROM users WHERE id = ?", [(int)$bannedBy]);
                        $adminName = $admin['display_name'] ?? ($admin['username'] ?? '');
                    }

                    (new NotificationModel($db))->notifyBan($userId, [
                        'reason' => $reason,
                        'expires_at' => $expiresAt,
                        'banned_by' => $bannedBy,
                        'banned_by_name' => $adminName,
                    ]);
                } catch (\Throwable $e) {
                }
            }

            return [true, LANG_USERBANHELPER_SUCCESS_BANNED];

        } catch (\Throwable $e) {
            return [false, LANG_USERBANHELPER_ERROR_SAVE . $e->getMessage()];
        }
    }

    public static function lift($userId, $liftedBy = null, $silent = false) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return false;
        }

        try {
            $db = self::db();

            $db->query(
                "UPDATE user_bans SET lifted_at = NOW(), lifted_by = ?
                 WHERE user_id = ? AND lifted_at IS NULL",
                [$liftedBy !== null ? (int)$liftedBy : null, $userId]
            );

            $db->query("UPDATE users SET status = 'active' WHERE id = ? AND status = 'banned'", [$userId]);

            if (!$silent) {
                self::$cache[$userId] = null;
            }

            return true;

        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function getHistory($userId, $limit = 20) {
        try {
            return self::db()->fetchAll(
                "SELECT b.*, a.username AS banned_by_username, a.display_name AS banned_by_name,
                        l.username AS lifted_by_username, l.display_name AS lifted_by_display_name
                 FROM user_bans b
                 LEFT JOIN users a ON a.id = b.banned_by
                 LEFT JOIN users l ON l.id = b.lifted_by
                 WHERE b.user_id = ?
                 ORDER BY b.id DESC
                 LIMIT " . (int)$limit,
                [(int)$userId]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function formatPeriod($expiresAt) {
        if (empty($expiresAt)) {
            return LANG_USERBANHELPER_PERIOD_FOREVER;
        }

        return date('d.m.Y H:i', strtotime($expiresAt));
    }

    public static function clearCache() {
        self::$cache = [];
    }
}
