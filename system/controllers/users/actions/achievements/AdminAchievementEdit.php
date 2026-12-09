<?php

namespace users\actions\achievements;

class AdminAchievementEdit extends AdminAchievementAction {

    public function execute() {
        try {
            $id = $this->params['id'] ?? null;
            if (!$id) {
                throw new \Exception(LANG_ACTION_USERS_ADMINACHIEVEMENTEDIT_NO_ID);
            }

            $achievement = $this->userModel->getAchievementById($id);
            if (!$achievement) {
                throw new \Exception(LANG_ACTION_USERS_ADMINACHIEVEMENTEDIT_NOT_FOUND);
            }

            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINACHIEVEMENTEDIT_BREADCRUMB_DASHBOARD, ADMIN_URL);
            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINACHIEVEMENTEDIT_BREADCRUMB_ACHIEVEMENTS, ADMIN_URL . '/user-achievements');
            $this->addBreadcrumb(sprintf(LANG_ACTION_USERS_ADMINACHIEVEMENTEDIT_BREADCRUMB_EDIT, $achievement['name']));

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handlePostRequest($id, $achievement);
                return;
            }

            $this->renderEditForm($achievement);

        } catch (\Exception $e) {
            \Notification::error($e->getMessage());
            $this->redirect(ADMIN_URL . '/user-achievements');
        }
    }

    private function handlePostRequest($id, $achievement) {

        if (empty($_POST['name'])) {
            throw new \Exception(LANG_ACTION_USERS_ADMINACHIEVEMENTEDIT_ERROR_NAME_REQUIRED);
        }

        $conditions = $this->prepareConditions();

        $achievementData = [
            'name' => $_POST['name'],
            'description' => $_POST['description'] ?? '',
            'icon' => $_POST['icon'] ?? 'trophy',
            'icon_color' => $_POST['icon_color'] ?? '#0088cc',
            'type' => $_POST['type'] ?? 'auto',
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'priority' => $_POST['priority'] ?? 0,
            'conditions' => $conditions
        ];

        $imageName = $this->handleImageUpload($achievement);
        if ($imageName) {
            $achievementData['image'] = $imageName;
        }

        if (isset($_POST['remove_image']) && $_POST['remove_image']) {
            $this->handleImageDelete($achievement);
            $achievementData['image'] = null;
        }

        $this->userModel->updateAchievement($id, $achievementData);

        \Notification::success(LANG_ACTION_USERS_ADMINACHIEVEMENTEDIT_SUCCESS);
        $this->redirect(ADMIN_URL . '/user-achievements');
    }

    private function prepareConditions() {
        $conditions = [];

        if (!empty($_POST['conditions'])) {
            foreach ($_POST['conditions'] as $condition) {
                if (!empty($condition['type']) && !empty($condition['operator']) && isset($condition['value'])) {
                    $conditions[] = [
                        'type' => $condition['type'],
                        'operator' => $condition['operator'],
                        'value' => $condition['value']
                    ];
                }
            }
        }

        return $conditions;
    }

    private function handleImageUpload($achievement) {
        if (empty($_FILES['image']['tmp_name'])) {
            return null;
        }

        $uploadDir = UPLOADS_PATH . '/achievements/';
        $fileName = \FileUpload::uploadImage($_FILES['image'], $uploadDir, 5120);
        if (!empty($achievement['image'])) {
            $oldImage = $uploadDir . basename((string)$achievement['image']);
            if (is_file($oldImage)) {
                @unlink($oldImage);
            }
        }
        return $fileName;
    }

    private function handleImageDelete($achievement) {
        if (!empty($achievement['image'])) {
            $uploadDir = UPLOADS_PATH . '/achievements/';
            $oldImage = $uploadDir . $achievement['image'];
            if (file_exists($oldImage)) {
                unlink($oldImage);
            }
        }
    }

    private function renderEditForm($achievement) {
        $this->render('admin/user-achievements/edit', [
            'achievement' => $achievement,
            'pageTitle' => LANG_ACTION_USERS_ADMINACHIEVEMENTEDIT_PAGE_TITLE
        ]);
    }
}