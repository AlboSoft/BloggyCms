<?php

namespace users\actions;

class AdminIndex extends UserAction {

    public function execute() {

        $this->addBreadcrumb(LANG_ACTION_USERS_ADMININDEX_BREADCRUMB_DASHBOARD, ADMIN_URL);
        $this->addBreadcrumb(LANG_ACTION_USERS_ADMININDEX_BREADCRUMB_USERS);

        try {

            $hints = [
                LANG_ACTION_USERS_ADMININDEX_HINT_1,
                LANG_ACTION_USERS_ADMININDEX_HINT_2,
                LANG_ACTION_USERS_ADMININDEX_HINT_3,
            ];

            $randomHint = $hints[array_rand($hints)];

            $role = $_GET['role'] ?? null;
            $status = $_GET['status'] ?? null;
            $group = $_GET['group'] ?? null;
            $search = $_GET['search'] ?? null;
            $regMode = $_GET['reg_mode'] ?? null;
            $regDate = $_GET['reg_date'] ?? null;
            $regDateFrom = $_GET['reg_date_from'] ?? null;
            $regDateTo = $_GET['reg_date_to'] ?? null;

            $users = $this->userModel->getUsersWithGroups([
                'role' => $role,
                'status' => $status,
                'group' => $group,
                'search' => $search,
                'reg_mode' => $regMode,
                'reg_date' => $regDate,
                'reg_date_from' => $regDateFrom,
                'reg_date_to' => $regDateTo
            ]);

            if (\SettingsHelper::get('controller_users', 'admin_top', true)) {
                $users = $this->sortUsersWithAdminsFirst($users);
            }

            $showLastAchievement = \UserModel::isShowLastAchievementEnabled();

            if ($showLastAchievement) {
                foreach ($users as &$user) {
                    $lastAchievement = $this->userModel->getLastAchievement($user['id']);
                    $user['last_achievement'] = $lastAchievement;
                }
            }

            $allGroups = $this->userModel->getAllGroups();

            $this->render('admin/users/index', [
                'users' => $users,
                'allGroups' => $allGroups,
                'randomHint' => $randomHint,
                'showLastAchievement' => $showLastAchievement,
                'pageTitle' => LANG_ACTION_USERS_ADMININDEX_PAGE_TITLE
            ]);

        } catch (\Exception $e) {
            \Notification::error(LANG_ACTION_USERS_ADMININDEX_ERROR . ' ' . $e->getMessage());
            $this->redirect(ADMIN_URL);
        }
    }

    private function sortUsersWithAdminsFirst($users) {
        usort($users, function($a, $b) {

            $aIsAdmin = $this->isUserAdmin($a);
            $bIsAdmin = $this->isUserAdmin($b);

            if ($aIsAdmin && !$bIsAdmin) {
                return -1;
            } elseif (!$aIsAdmin && $bIsAdmin) {
                return 1;
            } else {
                return strcmp($a['username'], $b['username']);
            }
        });

        return $users;
    }

    private function isUserAdmin($user) {
        if (!empty($user['groups'])) {
            foreach ($user['groups'] as $group) {
                if (isset($group['name']) && $group['name'] === LANG_ACTION_USERS_ADMININDEX_ADMIN_GROUP_NAME) {
                    return true;
                }

                if (isset($group['system_name']) && $group['system_name'] === 'administrators') {
                    return true;
                }
            }
        }

        if (isset($user['is_admin']) && $user['is_admin'] == 1) {
            return true;
        }

        return false;
    }
}