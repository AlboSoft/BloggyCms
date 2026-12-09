<?php

namespace users\actions;

class AdminEdit extends UserAction {

    private $fieldManager;

    public function __construct($db, $params = []) {
        parent::__construct($db, $params);
        $this->fieldManager = new \FieldManager($db);
    }

    public function execute() {
        $id = $this->params['id'] ?? null;

        if (!$id) {
            \Notification::error(LANG_ACTION_USERS_ADMINEDIT_NO_ID);
            $this->redirect(ADMIN_URL . '/users');
            return;
        }

        try {
            $user = $this->loadUser($id);

            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINEDIT_BREADCRUMB_DASHBOARD, ADMIN_URL);
            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINEDIT_BREADCRUMB_USERS, ADMIN_URL . '/users');
            $this->addBreadcrumb(sprintf(LANG_ACTION_USERS_ADMINEDIT_BREADCRUMB_EDIT, ($user['display_name'] ?: $user['username'])));

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handlePostRequest($id, $user);
                return;
            }

            $this->renderEditForm($user);

        } catch (\Exception $e) {
            $this->handleError($e, $id);
        }
    }

    private function loadUser($id) {
        $user = $this->userModel->getById($id);
        if (!$user) {
            throw new \Exception(LANG_ACTION_USERS_ADMINEDIT_USER_NOT_FOUND);
        }
        return $user;
    }

    private function handlePostRequest($id, $user) {
        $this->validateRequiredFields();
        $this->checkUniqueness($id);

        if ($id == 1 && (!isset($_POST['is_admin']) || $_POST['is_admin'] != 1)) {
            throw new \Exception(LANG_ACTION_USERS_ADMINEDIT_CANNOT_REMOVE_MAIN_ADMIN_ADMIN);
        }

        $currentUserId = $this->getCurrentUserId();
        if ($id == $currentUserId && (!isset($_POST['is_admin']) || $_POST['is_admin'] != 1) && $user['is_admin'] == 1) {
            throw new \Exception(LANG_ACTION_USERS_ADMINEDIT_CANNOT_REMOVE_OWN_ADMIN);
        }

        $isTargetAdmin = ($id == 1) || !empty($user['is_admin']) || (isset($_POST['is_admin']) && $_POST['is_admin'] == 1);
        if ($isTargetAdmin && ($_POST['status'] ?? 'active') === 'banned') {
            throw new \Exception(LANG_ACTION_USERS_ADMINEDIT_CANNOT_BAN_ADMIN);
        }

        $userData = $this->prepareUserData($user);
        $userData = $this->handlePasswordChange($userData);
        $userData = $this->handleAvatarUpdate($userData, $user);

        $this->saveCustomFields($id, $user);
        $this->updateUserGroups($id);
        $this->updateUserAchievements($id);
        $this->userModel->update($id, $userData);

        if ($id == $currentUserId) {
            $updatedUser = $this->userModel->getById($id);
            $_SESSION['is_admin'] = ($updatedUser['is_admin'] == 1);
        }

        \Notification::success(LANG_ACTION_USERS_ADMINEDIT_SUCCESS);
        $this->redirect(ADMIN_URL . '/users');
    }

    private function validateRequiredFields() {
        if (empty($_POST['username'])) {
            throw new \Exception(LANG_ACTION_USERS_ADMINEDIT_ERROR_USERNAME_REQUIRED);
        }

        if (empty($_POST['email'])) {
            throw new \Exception(LANG_ACTION_USERS_ADMINEDIT_ERROR_EMAIL_REQUIRED);
        }
    }

    private function checkUniqueness($id) {
        $existingUser = $this->userModel->getByUsername($_POST['username']);
        if ($existingUser && $existingUser['id'] != $id) {
            throw new \Exception(LANG_ACTION_USERS_ADMINEDIT_ERROR_USERNAME_EXISTS);
        }

        $existingUser = $this->userModel->getByEmail($_POST['email']);
        if ($existingUser && $existingUser['id'] != $id) {
            throw new \Exception(LANG_ACTION_USERS_ADMINEDIT_ERROR_EMAIL_EXISTS);
        }
    }

    private function prepareUserData($user) {
        $isAdmin = ($user['id'] == 1) ? 1 : (isset($_POST['is_admin']) ? 1 : 0);
        $status = $isAdmin ? 'active' : ($_POST['status'] ?? 'active');

        return [
            'username' => $_POST['username'],
            'email' => $_POST['email'],
            'display_name' => $_POST['display_name'] ?? null,
            'website' => $_POST['website'] ?? null,
            'bio' => $_POST['bio'] ?? null,
            'is_admin' => $isAdmin,
            'status' => $status
        ];
    }

    private function handlePasswordChange($userData) {
        if (!empty($_POST['password'])) {
            if ($_POST['password'] !== $_POST['password_confirm']) {
                throw new \Exception(LANG_ACTION_USERS_ADMINEDIT_ERROR_PASSWORD_MISMATCH);
            }
            $userData['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        return $userData;
    }

    private function handleAvatarUpdate($userData, $user) {
        if (!empty($_FILES['avatar']['tmp_name'])) {
            $uploadDir = UPLOADS_PATH . '/avatars/';
            $fileName = \FileUpload::uploadImage($_FILES['avatar'], $uploadDir, 5120);
            $this->deleteOldAvatar($user);
            $userData['avatar'] = $fileName;
        }

        if (isset($_POST['remove_avatar']) && $_POST['remove_avatar']) {
            $this->deleteOldAvatar($user);
            $userData['avatar'] = 'default.jpg';
        }

        return $userData;
    }

    private function deleteOldAvatar($user) {
        if (!empty($user['avatar']) && $user['avatar'] !== 'default.jpg') {
            $avatarPath = UPLOADS_PATH . '/avatars/' . $user['avatar'];
            if (file_exists($avatarPath)) {
                unlink($avatarPath);
            }
        }
    }

    private function saveCustomFields($userId, $user) {
        $customFields = $this->fieldModel->getActiveByEntityType('user');
        $currentValues = $this->getCurrentFieldValues($userId);

        foreach ($customFields as $field) {
            try {
                $value = $this->fieldManager->processFieldValue(
                    $field,
                    $_POST,
                    $_FILES,
                    $currentValues
                );

                if ($value !== null) {
                    $this->fieldModel->saveFieldValue(
                        'user',
                        $userId,
                        $field['system_name'],
                        $value
                    );
                }

            } catch (\Exception $e) {
                \Notification::error(sprintf(LANG_ACTION_USERS_ADMINEDIT_ERROR_FIELD_SAVE, $field['name'], $e->getMessage()));
            }
        }
    }

    private function getCurrentFieldValues($userId) {
        $values = [];

        $results = $this->db->fetchAll("
            SELECT f.system_name, fv.value 
            FROM field_values fv
            JOIN fields f ON fv.field_id = f.id
            WHERE fv.entity_type = 'user' AND fv.entity_id = ?
        ", [$userId]);

        foreach ($results as $row) {
            $values[$row['system_name']] = $row['value'];
        }

        return $values;
    }

    private function updateUserGroups($userId) {
        if (isset($_POST['groups'])) {
            $this->userModel->updateUserGroups($userId, $_POST['groups']);
        } else {
            $this->userModel->updateUserGroups($userId, []);
        }
    }

    private function updateUserAchievements($userId) {
        if (!isset($_POST['achievements'])) {
            return;
        }

        $currentAchievements = $this->userModel->getUserUnlockedAchievements($userId);
        $currentAchievementIds = array_column($currentAchievements, 'id');

        foreach ($_POST['achievements'] as $achievementId) {
            if (!in_array($achievementId, $currentAchievementIds)) {
                $achievement = $this->userModel->getAchievementById($achievementId);
                if ($achievement && $achievement['type'] == 'manual') {
                    $this->userModel->assignAchievementToUser($userId, $achievementId);
                }
            }
        }

        foreach ($currentAchievements as $achievement) {
            if ($achievement['type'] == 'manual' && !in_array($achievement['id'], $_POST['achievements'])) {
                $this->userModel->removeAchievementFromUser($userId, $achievement['id']);
            }
        }
    }

    private function renderEditForm($user) {
        $customFields = $this->fieldModel->getActiveByEntityType('user');
        $fieldValues = $this->getCurrentFieldValues($user['id']);

        $this->render('admin/users/edit', [
            'user' => $user,
            'customFields' => $customFields,
            'fieldValues' => $fieldValues,
            'pageTitle' => LANG_ACTION_USERS_ADMINEDIT_PAGE_TITLE
        ]);
    }

    private function handleError($e, $id) {
        \Notification::error($e->getMessage());

        $user = $this->userModel->getById($id);
        $customFields = $this->fieldModel->getActiveByEntityType('user');

        $this->render('admin/users/edit', [
            'user' => array_merge($user, $_POST),
            'customFields' => $customFields,
            'pageTitle' => LANG_ACTION_USERS_ADMINEDIT_PAGE_TITLE
        ]);
    }
}