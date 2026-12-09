<?php

class AchievementTriggers {

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function onUserRegistered($userId) {
        try {
            $this->checkAchievementsForUser($userId);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function onPostLiked($userId, $postId = null) {
        try {
            $this->checkAchievementsForUser($userId);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function onPostBookmarked($userId, $postId = null) {
        try {
            $result = $this->db->fetch(
                "SELECT COUNT(*) as count FROM bookmarks WHERE user_id = ?",
                [$userId]
            );
            $currentBookmarks = (int)($result['count'] ?? 0);

            $this->checkAchievementsForUser($userId);

            $achievement14 = $this->db->fetch(
                "SELECT * FROM user_achievements WHERE id = 14"
            );
            if ($achievement14) {
                $conditions = $this->db->fetchAll(
                    "SELECT * FROM achievement_conditions WHERE achievement_id = 14",
                    []
                );

                foreach ($conditions as $condition) {
                    $userValue = $this->getUserStatValue($userId, $condition['condition_type']);
                    $isMet = $this->evaluateCondition($userValue, $condition['operator'], $condition['value']);
                }
            }

            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    private function checkAchievementsForUser($userId) {
        $achievements = $this->db->fetchAll(
            "SELECT ua.* FROM user_achievements ua 
             WHERE ua.type = 'auto' AND ua.is_active = 1"
        );

        foreach ($achievements as $achievement) {
            $this->checkSingleAchievement($userId, $achievement);
        }
    }

    private function checkSingleAchievement($userId, $achievement) {
        $conditions = $this->db->fetchAll(
            "SELECT * FROM achievement_conditions WHERE achievement_id = ?",
            [$achievement['id']]
        );

        if (empty($conditions)) {
            return false;
        }

        $allConditionsMet = true;

        foreach ($conditions as $condition) {
            $userValue = $this->getUserStatValue($userId, $condition['condition_type']);

            if (!$this->evaluateCondition($userValue, $condition['operator'], $condition['value'])) {
                $allConditionsMet = false;
                break;
            }
        }

        if ($allConditionsMet) {
            $this->unlockAchievement($userId, $achievement['id']);
        }

        return $allConditionsMet;
    }

    private function getUserStatValue($userId, $statType) {
        switch ($statType) {
            case 'registration_days':
                $user = $this->db->fetch(
                    "SELECT created_at FROM users WHERE id = ?",
                    [$userId]
                );

                if ($user && $user['created_at']) {
                    $regDate = new DateTime($user['created_at']);
                    $now = new DateTime();
                    $interval = $regDate->diff($now);
                    $days = (int)$interval->days;
                    return $days;
                }
                return 0;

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

    private function evaluateCondition($value, $operator, $expected) {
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

    private function unlockAchievement($userId, $achievementId) {
        $exists = $this->db->fetch(
            "SELECT id FROM user_achievements_data 
             WHERE user_id = ? AND achievement_id = ? AND is_unlocked = 1",
            [$userId, $achievementId]
        );

        if ($exists) {
            return true;
        }

        $data = $this->db->fetch(
            "SELECT id FROM user_achievements_data 
             WHERE user_id = ? AND achievement_id = ?",
            [$userId, $achievementId]
        );

        if ($data) {
            $this->db->query(
                "UPDATE user_achievements_data 
                 SET is_unlocked = 1, unlocked_at = NOW(), updated_at = NOW()
                 WHERE user_id = ? AND achievement_id = ?",
                [$userId, $achievementId]
            );
        } else {
            $this->db->query(
                "INSERT INTO user_achievements_data (user_id, achievement_id, progress, max_value, is_unlocked, unlocked_at)
                 VALUES (?, ?, 100, 100, 1, NOW())",
                [$userId, $achievementId]
            );
        }

        $this->notifyUnlocked($userId, $achievementId);

        return true;
    }

    private function notifyUnlocked($userId, $achievementId) {
        if (!class_exists('NotificationModel')) {
            return;
        }

        try {
            $achievement = $this->db->fetch(
                "SELECT id, name, image, icon FROM user_achievements WHERE id = ?",
                [(int)$achievementId]
            );

            if (!$achievement) {
                return;
            }

            (new \NotificationModel($this->db))->notifyAchievementUnlocked((int)$userId, $achievement);
        } catch (\Throwable $e) {
        }
    }

    public function onCommentCreated($userId) {
        return $this->checkAchievementsForUser($userId);
    }

    public function onUserLogin($userId) {
        return $this->checkAchievementsForUser($userId);
    }
}