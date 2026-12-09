<?php

namespace users\actions\groups;

class AdminGroupCreate extends AdminGroupAction {

    public function execute() {
        try {

            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINGROUPCREATE_BREADCRUMB_DASHBOARD, ADMIN_URL);
            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINGROUPCREATE_BREADCRUMB_GROUPS, ADMIN_URL . '/user-groups');
            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINGROUPCREATE_BREADCRUMB_CREATE);

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handlePostRequest();
                return;
            }

            $this->renderCreateForm();

        } catch (\Exception $e) {
            $this->handleError($e);
        }
    }

    private function handlePostRequest() {
        if (empty($_POST['name'])) {
            throw new \Exception(LANG_ACTION_USERS_ADMINGROUPCREATE_ERROR_NAME_REQUIRED);
        }

        $groupData = [
            'name' => $_POST['name'],
            'description' => $_POST['description'] ?? '',
            'is_default' => isset($_POST['is_default']) ? 1 : 0
        ];

        $groupId = $this->userModel->createGroup($groupData);

        \Notification::success(LANG_ACTION_USERS_ADMINGROUPCREATE_SUCCESS);
        $this->redirect(ADMIN_URL . '/user-groups');
    }

    private function renderCreateForm() {
        $this->render('admin/user-groups/create', [
            'pageTitle' => LANG_ACTION_USERS_ADMINGROUPCREATE_PAGE_TITLE
        ]);
    }

    private function handleError($e) {
        \Notification::error($e->getMessage());

        $this->render('admin/user-groups/create', [
            'group' => $_POST,
            'pageTitle' => LANG_ACTION_USERS_ADMINGROUPCREATE_PAGE_TITLE
        ]);
    }
}