<?php

class UserActivityManager {

    private $db;

    private static $instance = null;

    private $cache = [];

    private $activityTableExists = null;

    private $sessionsTableExists = null;

    const ONLINE_WINDOW = 300;

    const CACHE_TTL = 5;

    private function __construct($db) {
        $this->db = $db;
    }

    public static function getInstance($db = null) {
        if (self::$instance === null && $db) {
            self::$instance = new self($db);
        }
        return self::$instance;
    }

    private function table($table) {
        $prefix = method_exists($this->db, 'getPrefix') ? (string)$this->db->getPrefix() : '';
        return $prefix . $table;
    }

    private function tableExists($table) {
        if ($table === 'user_activity' && $this->activityTableExists !== null) {
            return $this->activityTableExists;
        }
        if ($table === 'user_sessions_online' && $this->sessionsTableExists !== null) {
            return $this->sessionsTableExists;
        }

        $exists = false;
        try {
            $this->db->query("SELECT 1 FROM `" . $this->table($table) . "` LIMIT 1");
            $exists = true;
        } catch (\Throwable $e) {
            $exists = false;
        }

        if ($table === 'user_activity') {
            $this->activityTableExists = $exists;
        } elseif ($table === 'user_sessions_online') {
            $this->sessionsTableExists = $exists;
        }

        return $exists;
    }

    private function ensureActivityTable() {
        if ($this->tableExists('user_activity')) {
            return true;
        }

        try {
            $this->db->query(
                "CREATE TABLE IF NOT EXISTS user_activity (
                    user_id INT NOT NULL,
                    last_activity TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                    session_id VARCHAR(128) DEFAULT NULL,
                    ip_address VARCHAR(45) DEFAULT NULL,
                    user_agent VARCHAR(255) DEFAULT NULL,
                    PRIMARY KEY (user_id),
                    KEY idx_last_activity (last_activity)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $this->activityTableExists = true;
            return true;
        } catch (\Throwable $e) {
            $this->activityTableExists = false;
            return false;
        }
    }

    public function touch($userId) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return false;
        }

        try {
            $this->recordLoginDay($userId);
        } catch (\Throwable $e) {

        }

        $updated = false;

        if ($this->ensureActivityTable()) {
            try {
                $sql = "INSERT INTO user_activity
                        (user_id, last_activity, session_id, ip_address, user_agent)
                        VALUES (?, NOW(), ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                        last_activity = NOW(),
                        session_id = VALUES(session_id),
                        ip_address = VALUES(ip_address),
                        user_agent = VALUES(user_agent)";

                $params = [
                    $userId,
                    function_exists('session_id') ? (string)session_id() : '',
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
                ];

                $this->db->query($sql, $params);
                $updated = true;
            } catch (\Throwable $e) {
                $updated = false;
            }
        }

        if (!$updated) {
            try {
                $this->db->query("UPDATE users SET last_login = NOW() WHERE id = ?", [$userId]);
                $updated = true;
            } catch (\Throwable $e) {

            }
        }

        $this->clearCache();

        return $updated;
    }

    public function recordLoginDay(int $userId): void {
        static $tableEnsured = false;
        if ($userId <= 0) {
            return;
        }
        try {
            if (!$tableEnsured) {
                $prefix = method_exists($this->db, 'getPrefix') ? (string)$this->db->getPrefix() : '';
                $this->db->query(
                    "CREATE TABLE IF NOT EXISTS " . $prefix . "user_login_days (
                        user_id INT NOT NULL,
                        login_date DATE NOT NULL,
                        PRIMARY KEY (user_id, login_date),
                        KEY idx_user_login_days_user (user_id)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
                );
                $tableEnsured = true;
            }
            $this->db->query(
                "INSERT IGNORE INTO user_login_days (user_id, login_date) VALUES (?, CURDATE())",
                [$userId]
            );
        } catch (\Throwable $e) {}
    }

    private function getLastActivityTimestamp($userId) {
        $candidates = [];

        if ($this->ensureActivityTable()) {
            try {
                $row = $this->db->fetch(
                    "SELECT last_activity FROM user_activity WHERE user_id = ? LIMIT 1",
                    [$userId]
                );
                if (!empty($row['last_activity'])) {
                    $candidates[] = $row['last_activity'];
                }
            } catch (\Throwable $e) {}
        }

        if ($this->tableExists('user_sessions_online')) {
            try {
                $row = $this->db->fetch(
                    "SELECT MAX(last_activity) AS last_activity FROM user_sessions_online WHERE user_id = ?",
                    [$userId]
                );
                if (!empty($row['last_activity'])) {
                    $candidates[] = $row['last_activity'];
                }
            } catch (\Throwable $e) {}
        }

        try {
            $row = $this->db->fetch("SELECT last_login FROM users WHERE id = ? LIMIT 1", [$userId]);
            if (!empty($row['last_login'])) {
                $candidates[] = $row['last_login'];
            }
        } catch (\Throwable $e) {}

        $latest = null;
        $latestTs = 0;
        foreach ($candidates as $candidate) {
            $ts = strtotime((string)$candidate);
            if ($ts && $ts > $latestTs) {
                $latestTs = $ts;
                $latest = (string)$candidate;
            }
        }

        return $latest;
    }

    public function isOnline($userId) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return false;
        }

        $cacheKey = "online_{$userId}";
        $currentTime = time();

        if (isset($this->cache[$cacheKey])) {
            list($status, $timestamp) = $this->cache[$cacheKey];
            if ($currentTime - $timestamp < self::CACHE_TTL) {
                return $status;
            }
        }

        $isOnline = false;

        try {
            $timestamp = $this->getLastActivityTimestamp($userId);
            if (!empty($timestamp)) {
                $lastTs = strtotime((string)$timestamp);
                if ($lastTs) {
                    $isOnline = ($currentTime - $lastTs) < self::ONLINE_WINDOW;
                }
            }
        } catch (\Throwable $e) {
            $isOnline = false;
        }

        $this->cache[$cacheKey] = [$isOnline, $currentTime];

        return $isOnline;
    }

    public function getLastActivityInfo($userId) {
        try {
            $timestamp = $this->getLastActivityTimestamp((int)$userId);

            if (empty($timestamp)) {
                return [
                    'human' => LANG_CORE_USERACTIVITY_NEVER,
                    'formatted' => '',
                    'iso' => '',
                    'days' => 0,
                    'timestamp' => null
                ];
            }

            return $this->formatActivityTime($timestamp);

        } catch (\Throwable $e) {
            return [
                'human' => LANG_CORE_USERACTIVITY_UNKNOWN,
                'formatted' => '',
                'iso' => '',
                'days' => 0,
                'timestamp' => null
            ];
        }
    }

    private function formatActivityTime($timestamp) {
        if (empty($timestamp)) {
            return [
                'human' => LANG_CORE_USERACTIVITY_NEVER,
                'formatted' => '',
                'iso' => '',
                'days' => 0,
                'timestamp' => null
            ];
        }

        $lastActivityTimestamp = strtotime($timestamp);
        if (!$lastActivityTimestamp) {
            return [
                'human' => LANG_CORE_USERACTIVITY_UNKNOWN,
                'formatted' => '',
                'iso' => '',
                'days' => 0,
                'timestamp' => null
            ];
        }

        $currentTimestamp = time();
        $secondsAgo = max(0, $currentTimestamp - $lastActivityTimestamp);

        if ($secondsAgo < 60) {
            $human = LANG_CORE_USERACTIVITY_JUST_NOW;
        } elseif ($secondsAgo < 3600) {
            $minutesAgo = (int)floor($secondsAgo / 60);
            $human = sprintf(LANG_CORE_USERACTIVITY_MINUTES_AGO, $minutesAgo);
        } elseif ($secondsAgo < 86400) {
            $hoursAgo = (int)floor($secondsAgo / 3600);
            $human = sprintf(LANG_CORE_USERACTIVITY_HOURS_AGO, $hoursAgo);
        } else {
            $daysAgo = (int)floor($secondsAgo / 86400);
            $human = sprintf(LANG_CORE_USERACTIVITY_DAYS_AGO, $daysAgo);
        }

        return [
            'human' => $human,
            'formatted' => date($this->getDateTimeFormat(), $lastActivityTimestamp),
            'iso' => date('c', $lastActivityTimestamp),
            'days' => (int)floor($secondsAgo / 86400),
            'timestamp' => $lastActivityTimestamp
        ];
    }

    private function getDateTimeFormat() {
        static $format = null;
        if ($format !== null) {
            return $format;
        }

        $dateFormat = 'd.m.Y';
        $timeFormat = 'H:i';

        try {
            if (class_exists('SettingsHelper')) {
                $dateFormat = (string)SettingsHelper::get('general', 'date_format', 'd.m.Y');
                $timeFormat = (string)SettingsHelper::get('general', 'time_format', 'H:i');
            }
        } catch (\Throwable $e) {
            $dateFormat = 'd.m.Y';
            $timeFormat = 'H:i';
        }

        if (!in_array($dateFormat, ['d.m.Y', 'Y-m-d', 'm/d/Y'], true)) {
            $dateFormat = 'd.m.Y';
        }
        if (!in_array($timeFormat, ['H:i', 'h:i A'], true)) {
            $timeFormat = 'H:i';
        }

        $format = trim($dateFormat . ' ' . $timeFormat);

        return $format;
    }

    public function clearCache() {
        $this->cache = [];
    }
}
