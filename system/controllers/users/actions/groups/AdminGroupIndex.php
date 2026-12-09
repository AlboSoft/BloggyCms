<?php

namespace users\actions\groups;

class AdminGroupIndex extends AdminGroupAction {

    public function execute() {
        try {

            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINGROUPINDEX_BREADCRUMB_DASHBOARD, ADMIN_URL);
            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINGROUPINDEX_BREADCRUMB_GROUPS, ADMIN_URL . '/user-groups');

            $groups = $this->userModel->getAllGroups();

            $this->render('admin/user-groups/index', [
                'groups' => $groups,
                'pageTitle' => LANG_ACTION_USERS_ADMINGROUPINDEX_PAGE_TITLE
            ]);

        } catch (\Exception $e) {
            \Notification::error(LANG_ACTION_USERS_ADMINGROUPINDEX_ERROR);
            $this->redirect(ADMIN_URL);
        }
    }

}