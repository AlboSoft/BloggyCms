<?php

namespace users\actions;

class FrontIndex extends UserAction {

    public function execute() {
        try {
            $this->addBreadcrumb(LANG_ACTION_USERS_FRONTINDEX_BREADCRUMB_HOME, BASE_URL);
            $this->addBreadcrumb(LANG_ACTION_USERS_FRONTINDEX_BREADCRUMB_USERS);
            $this->setPageTitle(LANG_ACTION_USERS_FRONTINDEX_PAGE_TITLE);

            if (class_exists('ProfileVisibilityHelper') && \ProfileVisibilityHelper::isUsersListHidden()) {
                $this->render('front/profile/hidden', [
                    'hiddenMode' => 'list',
                    'pageTitle' => LANG_ACTION_USERS_FRONTINDEX_PAGE_TITLE
                ]);
                return;
            }

            $showBanned = class_exists('ProfileVisibilityHelper') && \ProfileVisibilityHelper::showBannedUsers();
            $users = $showBanned ? $this->userModel->getActiveUsers(true) : $this->userModel->getActiveUsers();

            $activityManager = \UserActivityManager::getInstance($this->db);

            foreach ($users as &$user) {
                $this->enrichUserData($user, $activityManager);
            }

            $showLastAchievement = \UserModel::isShowLastAchievementEnabled();

            if ($showLastAchievement) {
                foreach ($users as &$user) {
                    $lastAchievement = $this->userModel->getLastAchievement($user['id']);
                    $user['last_achievement'] = $lastAchievement;
                }
            }

            $customFields = $this->fieldModel->getActiveByEntityType('user');
            $onlineCount = count(array_filter($users, function($user) {
                return !empty($user['is_online']);
            }));

            $this->render('front/users/users', [
                'users' => $users,
                'showBanned' => $showBanned,
                'customFields' => $customFields,
                'total_users' => count($users),
                'online_count' => $onlineCount,
                'showLastAchievement' => $showLastAchievement
            ]);

        } catch (\Exception $e) {
            \Notification::error(sprintf(LANG_ACTION_USERS_FRONTINDEX_ERROR, $e->getMessage()));
            $this->redirect(BASE_URL);
        }
    }

    private function enrichUserData(&$user, $activityManager) {
        $user['posts_count'] = $this->userModel->getUserStatValue($user['id'], 'posts_count');
        $user['comments_count'] = $this->userModel->getUserStatValue($user['id'], 'comments_count');
        $user['registration_days'] = $this->userModel->getUserStatValue($user['id'], 'registration_days');
        $this->enrichUserActivity($user, $activityManager);
        $user['groups'] = $this->userModel->getUserGroupsWithDetails($user['id']);
        $user['achievements'] = $this->userModel->getUserAchievements($user['id']);
        $user['unlocked_achievements_count'] = $this->countUnlockedAchievements($user['achievements']);

        if (empty($user['last_activity_human']) || $user['last_activity_human'] === LANG_ACTION_USERS_FRONTINDEX_NEVER) {
            if (!empty($user['last_login'])) {
                $user['last_activity_human'] = $this->formatActivityTime($user['last_login']);
                if (empty($user['last_activity_formatted'])) {
                    $user['last_activity_formatted'] = date('d.m.Y H:i', strtotime($user['last_login']));
                }
            } elseif (empty($user['last_activity_formatted'])) {
                $user['last_activity_human'] = LANG_ACTION_USERS_FRONTINDEX_NEVER;
            }
        }
    }

    private function enrichUserActivity(&$user, $activityManager) {
        if ($activityManager) {
            $user['is_online'] = $activityManager->isOnline($user['id']);
            $lastActivityInfo = $activityManager->getLastActivityInfo($user['id']);
            $user['last_activity_human'] = $lastActivityInfo['human'] ?? null;
            $user['last_activity_formatted'] = $lastActivityInfo['formatted'] ?? '';
            $user['last_activity_iso'] = $lastActivityInfo['iso'] ?? '';
            $user['last_activity_days'] = $lastActivityInfo['days'] ?? 0;
        } else {
            $user['is_online'] = false;
            $user['last_activity_human'] = null;
            $user['last_activity_formatted'] = '';
            $user['last_activity_iso'] = '';
            $user['last_activity_days'] = 0;
        }
    }

    private function formatActivityTime($timestamp) {
        if (empty($timestamp)) {
            return LANG_ACTION_USERS_FRONTINDEX_NEVER;
        }

        $lastActivityTimestamp = strtotime($timestamp);
        $currentTimestamp = time();
        $secondsAgo = $currentTimestamp - $lastActivityTimestamp;

        if ($secondsAgo < 60) {
            return LANG_ACTION_USERS_FRONTINDEX_JUST_NOW;
        } elseif ($secondsAgo < 3600) {
            $minutesAgo = floor($secondsAgo / 60);
            return sprintf(LANG_ACTION_USERS_FRONTINDEX_MINUTES_AGO, $minutesAgo);
        } elseif ($secondsAgo < 86400) {
            $hoursAgo = floor($secondsAgo / 3600);
            return sprintf(LANG_ACTION_USERS_FRONTINDEX_HOURS_AGO, $hoursAgo);
        } else {
            $daysAgo = floor($secondsAgo / 86400);
            return sprintf(LANG_ACTION_USERS_FRONTINDEX_DAYS_AGO, $daysAgo);
        }
    }

    private function countUnlockedAchievements($achievements) {
        if (empty($achievements)) {
            return 0;
        }

        $count = 0;
        foreach ($achievements as $achievement) {
            if (!empty($achievement['is_unlocked'])) {
                $count++;
            }
        }

        return $count;
    }
}