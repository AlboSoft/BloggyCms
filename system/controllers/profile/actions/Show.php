<?php

namespace profile\actions;

class Show extends ProfileAction {

    protected $username;

    public function setUsername($username) {
        $this->username = $username;
    }

    public function execute() {
        $username = $this->username ?: ($this->params['username'] ?? '');

        if (empty($username)) {
            $this->render('front/404', [], 404);
            return;
        }

        $user = $this->userModel->getByUsername($username);

        if (!$user) {
            $this->render('front/404', [], 404);
            return;
        }

        if (class_exists('ProfileVisibilityHelper') && \ProfileVisibilityHelper::isProfileHidden($user)) {
            $this->addBreadcrumb(LANG_ACTION_PROFILE_SHOW_BREADCRUMB_HOME, BASE_URL);
            $this->addBreadcrumb(LANG_ACTION_PROFILE_SHOW_HIDDEN_TITLE);
            $this->setPageTitle(LANG_ACTION_PROFILE_SHOW_HIDDEN_TITLE);

            $this->render('front/profile/hidden', [
                'hiddenMode' => 'profile',
                'pageTitle' => LANG_ACTION_PROFILE_SHOW_HIDDEN_TITLE
            ]);
            return;
        }

        $this->addBreadcrumb(LANG_ACTION_PROFILE_SHOW_BREADCRUMB_HOME, BASE_URL);
        $this->addBreadcrumb(LANG_ACTION_PROFILE_SHOW_BREADCRUMB_USERS, BASE_URL . '/users');
        $this->addBreadcrumb($user['display_name'] ?: $user['username']);
        $this->setPageTitle(sprintf(LANG_ACTION_PROFILE_SHOW_PAGE_TITLE, $user['display_name'] ?: $user['username']));

        $activityManager = \UserActivityManager::getInstance($this->db);

        $isOnline = $activityManager ? $activityManager->isOnline($user['id']) : false;
        $lastActivityInfo = $activityManager
            ? $activityManager->getLastActivityInfo($user['id'])
            : ['human' => LANG_ACTION_PROFILE_SHOW_LAST_ACTIVITY_UNKNOWN, 'formatted' => '', 'iso' => '', 'days' => 0, 'timestamp' => null];

        $isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
        $currentUserId = $_SESSION['user_id'] ?? null;
        $isOwnProfile = ($currentUserId && $currentUserId == $user['id']);

        $profileUserIsAdmin = (!empty($user['is_admin']) || $user['is_admin'] == 1);

        $userPosts = $this->postModel->getPublishedByUserId($user['id']);

        $bookmarks = [];
        if ($isOwnProfile) {
            $bookmarksResult = $this->postModel->getUserBookmarks($user['id'], 1, 10);
            $bookmarks = $bookmarksResult['posts'] ?? [];
        }

        $displayType = 'tabs';

        $commentsCount = $this->userModel->getUserStatValue($user['id'], 'comments_count');
        $daysSinceRegistration = $this->userModel->getUserStatValue($user['id'], 'registration_days');
        $postsCount = count($userPosts);
        $customFields = $this->fieldModel->getActiveByEntityType('user');

        if (class_exists('FieldAccessHelper')) {
            $customFields = \FieldAccessHelper::filterUserFields($customFields);
        }
        $allAchievements = $this->userModel->getUserAchievements($user['id']);

        $achievements = array_filter($allAchievements, function($achievement) {
            return $achievement['is_unlocked'];
        });

        $allActiveAchievements = $this->userModel->getAllAchievements(['active' => true]);
        $totalAchievementsInSystem = count($allActiveAchievements);
        $unlockedCount = count($achievements);
        $allAchievementsCount = count($allAchievements);
        $groups = $this->getUserGroups($user['id']);
        $isUserAdmin = (!empty($user['is_admin']) || $user['is_admin'] == 1);
        $showLastAchievement = \UserModel::isShowLastAchievementEnabled();
        $lastAchievement = null;

        if ($showLastAchievement) {
            $lastAchievement = $this->userModel->getLastAchievement($user['id']);
        }

        $userBan = class_exists('UserBanHelper') ? \UserBanHelper::getActiveBan((int)$user['id']) : null;
        $isProfileBanned = ($user['status'] ?? '') === 'banned' || !empty($userBan);

        $unreadNotifications = 0;
        if ($isOwnProfile && class_exists('NotificationModel')) {
            try {
                $unreadNotifications = (int)(new \NotificationModel($this->db))->getUnreadCount((int)$user['id']);
            } catch (\Throwable $e) {
                $unreadNotifications = 0;
            }
        }

        $this->render('front/profile/show', [
            'user' => $user,
            'userBan' => $userBan,
            'isProfileBanned' => $isProfileBanned,
            'unreadNotifications' => $unreadNotifications,
            'posts' => $userPosts,
            'bookmarks' => $bookmarks,
            'displayType' => $displayType,
            'canCreatePost' => class_exists('PostAuthoringHelper') && \PostAuthoringHelper::canCreatePosts(),
            'canEditOwnPost' => class_exists('PostAuthoringHelper') && \PostAuthoringHelper::canEditOwnPosts(),
            'is_own_profile' => $isOwnProfile,
            'isAdmin' => $isAdmin,
            'profileUserIsAdmin' => $profileUserIsAdmin,
            'customFields' => $customFields,
            'fieldModel' => $this->fieldModel,
            'isUserAdmin' => $isUserAdmin,
            'achievements' => $achievements,
            'allAchievementsCount' => $allAchievementsCount,
            'totalAchievementsInSystem' => $totalAchievementsInSystem,
            'unlockedCount' => $unlockedCount,
            'groups' => $groups,
            'commentsCount' => $commentsCount,
            'postsCount' => $postsCount,
            'daysSinceRegistration' => $daysSinceRegistration,
            'is_online' => $isOnline,
            'last_activity_human' => $lastActivityInfo['human'],
            'last_activity_formatted' => $lastActivityInfo['formatted'] ?? '',
            'last_activity_iso' => $lastActivityInfo['iso'] ?? '',
            'last_activity_days' => $lastActivityInfo['days'],
            'showLastAchievement' => $showLastAchievement,
            'last_achievement' => $lastAchievement
        ]);
    }

    private function getUserGroups($userId) {
        try {
            if (method_exists($this->userModel, 'getUserGroupsWithDetails')) {
                return $this->userModel->getUserGroupsWithDetails($userId);
            }

            return $this->db->fetchAll(
                "SELECT g.* 
                 FROM user_groups g 
                 INNER JOIN users_groups ug ON g.id = ug.group_id 
                 WHERE ug.user_id = ?
                 ORDER BY g.name",
                [$userId]
            );
        } catch (\Exception $e) {
            return [];
        }
    }

}