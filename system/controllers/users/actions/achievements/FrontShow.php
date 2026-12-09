<?php

namespace users\actions\achievements;

class FrontShow extends AdminAchievementAction {

    public function execute() {
        try {
            $id = $this->params['id'] ?? null;

            if (!$id) {
                $this->redirect(BASE_URL . '/achievements');
                return;
            }

            $achievement = $this->userModel->getAchievementById($id);

            if (!$achievement || !$achievement['is_active']) {
                $this->render('front/404', [], 404);
                return;
            }

            $this->addBreadcrumb(LANG_ACTION_USERS_FRONTSHOW_BREADCRUMB_HOME, BASE_URL);
            $this->addBreadcrumb(LANG_ACTION_USERS_FRONTSHOW_BREADCRUMB_USERS, BASE_URL . '/users');
            $this->addBreadcrumb(LANG_ACTION_USERS_FRONTSHOW_BREADCRUMB_ACHIEVEMENTS, BASE_URL . '/users/achievements');
            $this->addBreadcrumb($achievement['name']);
            $this->setPageTitle(sprintf(LANG_ACTION_USERS_FRONTSHOW_PAGE_TITLE, $achievement['name']));

            $this->enrichAchievementData($achievement, $id);

            $usersData = $this->getAchievementUsers($id);
            $userHasAchievement = $this->checkUserHasAchievement($id);

            $this->renderAchievementPage($achievement, $usersData, $userHasAchievement);

        } catch (\Exception $e) {
            \Notification::error(LANG_ACTION_USERS_FRONTSHOW_ERROR);
            $this->redirect(BASE_URL . '/achievements');
        }
    }

    private function enrichAchievementData(&$achievement, $id) {

        $achievement['conditions'] = $this->userModel->getAchievementConditions($id);
        $achievement['formatted_conditions'] = $this->userModel->formatConditions($achievement['conditions']);
        $achievement['unlocked_count'] = $this->userModel->getAchievementUnlockedCount($id);

        $totalUsers = $this->userModel->getTotalUsersCount();
        if ($totalUsers > 0) {
            $achievement['percent'] = round(($achievement['unlocked_count'] / $totalUsers) * 100, 1);
        } else {
            $achievement['percent'] = 0;
        }
    }

    private function getAchievementUsers($id) {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $page = max(1, $page);
        $perPage = 20;

        return $this->userModel->getAchievementUsers($id, $page, $perPage);
    }

    private function checkUserHasAchievement($id) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        return $this->userModel->userHasAchievement($_SESSION['user_id'], $id);
    }

    private function renderAchievementPage($achievement, $usersData, $userHasAchievement) {
        $this->render('front/users/achievements/show', [
            'achievement' => $achievement,
            'users' => $usersData['users'],
            'pagination' => [
                'total' => $usersData['total'],
                'page' => $usersData['page'],
                'per_page' => $usersData['per_page'],
                'total_pages' => $usersData['total_pages']
            ],
            'userHasAchievement' => $userHasAchievement,
            'pageTitle' => sprintf(LANG_ACTION_USERS_FRONTSHOW_RENDER_TITLE, $achievement['name'])
        ]);
    }
}