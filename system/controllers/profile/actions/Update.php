<?php

namespace profile\actions;

class Update extends ProfileAction {

    const BIO_MAX_LENGTH = 500;

    public function execute() {

        $this->checkAuthentication();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_INVALID_METHOD, '/profile/edit');
            return;
        }

        if (!$this->validateCsrfToken()) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_INVALID_CSRF, '/profile/edit');
            return;
        }

        if (class_exists('UserBanHelper') && \UserBanHelper::isBanned((int)$_SESSION['user_id'])) {
            $this->redirectWithError(LANG_USERBANHELPER_ACTION_DENIED, '/profile/edit');
            return;
        }

        $user = $this->userModel->getById($_SESSION['user_id']);

        if (!$user) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_USER_NOT_FOUND, '/profile/edit');
            return;
        }

        $updateData = $this->prepareUpdateData();

        if ($this->processUpdate($user, $updateData)) {
            $this->redirectWithSuccess('/profile/edit');
        }
    }

    private function prepareUpdateData() {
        $data = [
            'display_name' => trim($_POST['display_name'] ?? ''),
            'email' => $this->validateEmail($_POST['email'] ?? ''),
            'website' => $this->validateWebsite($_POST['website'] ?? ''),
            'bio' => mb_substr(trim($_POST['bio'] ?? ''), 0, self::BIO_MAX_LENGTH),
            'updated_at' => date('Y-m-d H:i:s'),
            'profile_hide_members' => !empty($_POST['profile_hide_members']) ? 1 : 0,
            'profile_hide_guests' => !empty($_POST['profile_hide_guests']) ? 1 : 0,
            'cover_zoom' => $this->clampPercent($_POST['cover_zoom'] ?? 100, 100, 250)
        ];

        $coverShiftLimit = (int)floor(($data['cover_zoom'] - 100) / 2);
        $data['cover_x'] = $this->clampPercent($_POST['cover_x'] ?? 0, -$coverShiftLimit, $coverShiftLimit);
        $data['cover_y'] = $this->clampPercent($_POST['cover_y'] ?? 0, -$coverShiftLimit, $coverShiftLimit);

        if (!empty($_POST['remove_cover'])) {
            $this->deleteCoverFile();
            $data['cover_image'] = '';
        }

        if (!empty($_FILES['cover']['tmp_name'])) {
            $coverResult = $this->handleCoverUpload();
            if ($coverResult) {
                $data['cover_image'] = $coverResult;
            }
        }

        if (!empty($_FILES['avatar']['tmp_name'])) {
            $avatarResult = $this->handleAvatarUpload();
            if ($avatarResult) {
                $data['avatar'] = $avatarResult;
            }
        }

        return array_filter($data, function($value) {
            return $value !== null;
        });
    }

    private function processUpdate($user, $updateData) {
        if (!empty($_POST['new_password'])) {
            if (!$this->userModel->updatePassword(
                $user['id'],
                $_POST['current_password'] ?? '',
                $_POST['new_password']
            )) {
                $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_INVALID_PASSWORD, '/profile/edit');
                return false;
            }
        }

        if (!empty($updateData) && !$this->userModel->update($user['id'], $updateData)) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_SAVE_ERROR, '/profile/edit');
            return false;
        }

        if (!$this->saveCustomFields($user['id'])) {
            return false;
        }

        $this->updateSession($updateData);

        return true;
    }

    private function saveCustomFields($userId) {
        try {
            $customFields = $this->fieldModel->getActiveByEntityType('user');
            $currentValues = $this->fieldModel->getFieldValues($userId, 'user');
            $fieldManager = new \FieldManager($this->db);

            foreach ($customFields as $field) {

                $isRequired = (bool)$field['is_required'];

                if ($isRequired) {
                    $postKey = 'field_' . $field['system_name'];
                    $value = $_POST[$postKey] ?? null;

                    if (empty($value) && $value !== '0') {
                        $this->redirectWithError(sprintf(LANG_ACTION_PROFILE_UPDATE_FIELD_REQUIRED, $field['name']), '/profile/edit');
                        return false;
                    }
                }
            }

            foreach ($customFields as $field) {
                $processedValue = $fieldManager->processFieldValue(
                    $field,
                    $_POST,
                    $_FILES,
                    $currentValues
                );

                if ($processedValue !== null) {
                    $result = $this->fieldModel->saveFieldValue(
                        'user',
                        $userId,
                        $field['system_name'],
                        $processedValue
                    );

                    if (!$result) {
                        throw new \Exception(sprintf(LANG_ACTION_PROFILE_UPDATE_FIELD_SAVE_ERROR, $field['name']));
                    }
                } elseif ($field['type'] === 'flag') {
                    $this->fieldModel->saveFieldValue(
                        'user',
                        $userId,
                        $field['system_name'],
                        '0'
                    );
                }
            }

            return true;

        } catch (\Exception $e) {
            $this->redirectWithError(sprintf(LANG_ACTION_PROFILE_UPDATE_FIELDS_ERROR, $e->getMessage()), '/profile/edit');
            return false;
        }
    }

    private function handleAvatarUpload() {
        $file = $_FILES['avatar'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => LANG_ACTION_PROFILE_UPDATE_ERROR_INI_SIZE,
                UPLOAD_ERR_FORM_SIZE => LANG_ACTION_PROFILE_UPDATE_ERROR_FORM_SIZE,
                UPLOAD_ERR_PARTIAL => LANG_ACTION_PROFILE_UPDATE_ERROR_PARTIAL,
                UPLOAD_ERR_NO_FILE => LANG_ACTION_PROFILE_UPDATE_ERROR_NO_FILE,
                UPLOAD_ERR_NO_TMP_DIR => LANG_ACTION_PROFILE_UPDATE_ERROR_NO_TMP_DIR,
                UPLOAD_ERR_CANT_WRITE => LANG_ACTION_PROFILE_UPDATE_ERROR_CANT_WRITE,
                UPLOAD_ERR_EXTENSION => LANG_ACTION_PROFILE_UPDATE_ERROR_EXTENSION
            ];
            $errorMsg = $errorMessages[$file['error']] ?? LANG_ACTION_PROFILE_UPDATE_ERROR_UNKNOWN;
            $this->redirectWithError(sprintf(LANG_ACTION_PROFILE_UPDATE_AVATAR_ERROR, $errorMsg), '/profile/edit');
            return null;
        }

        $uploadDir = UPLOADS_PATH . '/avatars/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $safeExt = \FileUpload::verifyImageAndGetExtension($file['tmp_name'], $allowedTypes);

        if ($safeExt === null) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_AVATAR_TYPE_ERROR, '/profile/edit');
            return null;
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_AVATAR_SIZE_ERROR, '/profile/edit');
            return null;
        }

        $currentUser = $this->userModel->getById($_SESSION['user_id']);
        if (!empty($currentUser['avatar']) && $currentUser['avatar'] !== 'default.jpg') {
            $oldAvatarPath = $uploadDir . basename((string)$currentUser['avatar']);
            if (is_file($oldAvatarPath)) {
                @unlink($oldAvatarPath);
            }
        }

        $filename = 'user_' . (int)$_SESSION['user_id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExt;
        $targetPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_AVATAR_UPLOAD_ERROR, '/profile/edit');
            return null;
        }

        return $filename;
    }

    private function clampPercent($value, $min, $max) {
        $value = (int)$value;

        if ($value < $min) { return $min; }
        if ($value > $max) { return $max; }

        return $value;
    }

    private function handleCoverUpload() {
        $file = $_FILES['cover'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => LANG_ACTION_PROFILE_UPDATE_ERROR_INI_SIZE,
                UPLOAD_ERR_FORM_SIZE => LANG_ACTION_PROFILE_UPDATE_ERROR_FORM_SIZE,
                UPLOAD_ERR_PARTIAL => LANG_ACTION_PROFILE_UPDATE_ERROR_PARTIAL,
                UPLOAD_ERR_NO_FILE => LANG_ACTION_PROFILE_UPDATE_ERROR_NO_FILE,
                UPLOAD_ERR_NO_TMP_DIR => LANG_ACTION_PROFILE_UPDATE_ERROR_NO_TMP_DIR,
                UPLOAD_ERR_CANT_WRITE => LANG_ACTION_PROFILE_UPDATE_ERROR_CANT_WRITE,
                UPLOAD_ERR_EXTENSION => LANG_ACTION_PROFILE_UPDATE_ERROR_EXTENSION
            ];
            $errorMsg = $errorMessages[$file['error']] ?? LANG_ACTION_PROFILE_UPDATE_ERROR_UNKNOWN;
            $this->redirectWithError(sprintf(LANG_ACTION_PROFILE_UPDATE_COVER_ERROR, $errorMsg), '/profile/edit');
            return null;
        }

        $uploadDir = UPLOADS_PATH . '/covers/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $safeExt = \FileUpload::verifyImageAndGetExtension($file['tmp_name'], $allowedTypes);

        if ($safeExt === null) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_COVER_TYPE_ERROR, '/profile/edit');
            return null;
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_COVER_SIZE_ERROR, '/profile/edit');
            return null;
        }

        $this->deleteCoverFile();

        $filename = 'cover_' . (int)$_SESSION['user_id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExt;
        $targetPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_COVER_UPLOAD_ERROR, '/profile/edit');
            return null;
        }

        return $filename;
    }

    private function deleteCoverFile() {
        $currentUser = $this->userModel->getById($_SESSION['user_id']);

        if (!empty($currentUser['cover_image'])) {
            $path = UPLOADS_PATH . '/covers/' . basename((string)$currentUser['cover_image']);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function updateSession($data) {
        if (isset($data['display_name'])) {
            $_SESSION['display_name'] = $data['display_name'];
        }
        if (isset($data['avatar'])) {
            $_SESSION['avatar'] = $data['avatar'];
        }
    }

    private function validateEmail($email) {
        $email = trim($email);

        if (empty($email)) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_EMAIL_EMPTY, '/profile/edit');
            return null;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_EMAIL_INVALID, '/profile/edit');
            return null;
        }

        $existingUser = $this->userModel->getByEmail($email);
        if ($existingUser && $existingUser['id'] != $_SESSION['user_id']) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_EMAIL_EXISTS, '/profile/edit');
            return null;
        }

        return $email;
    }

    private function validateWebsite($website) {
        $website = trim($website);

        if (empty($website)) {
            return '';
        }

        if (!preg_match('/^https?:\/\//', $website)) {
            $website = 'http://' . $website;
        }

        if (!filter_var($website, FILTER_VALIDATE_URL)) {
            $this->redirectWithError(LANG_ACTION_PROFILE_UPDATE_WEBSITE_INVALID, '/profile/edit');
            return null;
        }

        return $website;
    }
}