<?php

class AchievementsHelper {

    private static $db = null;

    public static function setDatabase($db) {
        self::$db = $db;
    }

    public static function getUserAchievements($userId) {
        if (!self::$db) return [];

        $userModel = new UserModel(self::$db);
        return $userModel->getUserAchievements($userId);
    }

    public static function getAchievementProgress($userId, $achievementId) {
        if (!self::$db) return 0;

        $userModel = new UserModel(self::$db);
        $data = self::$db->fetch(
            "SELECT progress, max_value FROM user_achievements_data 
             WHERE user_id = ? AND achievement_id = ?",
            [$userId, $achievementId]
        );

        if ($data && $data['max_value'] > 0) {
            return ($data['progress'] / $data['max_value']) * 100;
        }

        return 0;
    }

    public static function updateUserStat($userId, $statType, $increment = 1) {
        if (!self::$db) return false;

        $userModel = new UserModel(self::$db);
        return $userModel->updateUserStats($userId, $statType);
    }

    public static function renderAchievementBadge($achievement, $size = 'md') {
        $sizes = [
            'sm' => '32px',
            'md' => '64px',
            'lg' => '96px'
        ];

        $sizePx = $sizes[$size] ?? '64px';

        ob_start();
        ?>
        <div class="achievement-badge" style="position: relative; width: <?= $sizePx ?>; height: <?= $sizePx ?>;">
            <?php if($achievement['image']) { ?>
                <img src="<?= BASE_URL ?>/uploads/achievements/<?= $achievement['image'] ?>" 
                    alt="<?= html($achievement['name']) ?>"
                    class="img-fluid rounded-circle"
                    style="width: 100%; height: 100%; object-fit: cover;">
            <?php } else { ?>
                <div class="rounded-circle d-flex align-items-center justify-content-center"
                    style="width: 100%; height: 100%; background: <?= $achievement['icon_color'] ?>;">
                    <?= bloggy_icon('bs', $achievement['icon'] ?? 'trophy', $size == 'sm' ? '16' : ($size == 'md' ? '24' : '32'), '#fff') ?>
                </div>
            <?php } ?>
            
            <?php if($achievement['is_unlocked']) { ?>
                <div class="position-absolute top-0 end-0">
                    <?= bloggy_icon('bs', 'check-circle-fill', $size == 'sm' ? '12' : '16', 'currentColor', 'text-success') ?>
                </div>
            <?php } ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function renderAchievementList($userId) {
        if (!self::$db) return '';

        $achievements = self::getUserAchievements($userId);
        if (empty($achievements)) {
            return '<p class="text-muted">' . LANG_HELPER_ACHIEVEMENTS_NO_ACHIEVEMENTS . '</p>';
        }

        ob_start();
        ?>
        <div class="achievements-grid">
            <?php foreach($achievements as $achievement) { ?>
                <div class="achievement-item <?= $achievement['is_unlocked'] ? 'unlocked' : 'locked' ?>"
                    data-bs-toggle="tooltip" 
                    title="<?= html($achievement['name']) ?> - <?= html($achievement['description']) ?>">
                    <?php echo self::renderAchievementBadge($achievement, 'sm'); ?>
                    
                    <?php if(!$achievement['is_unlocked']) { ?>
                        <div class="progress mt-1" style="height: 4px;">
                            <div class="progress-bar" 
                                style="width: <?= self::getAchievementProgress($userId, $achievement['id']) ?>%"></div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function checkAndUnlockAchievements($userId) {
        if (!self::$db) return false;

        $userModel = new UserModel(self::$db);
        return $userModel->updateUserStats($userId, 'all');
    }
}