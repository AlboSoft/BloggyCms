<?php

namespace search\actions;

class AdminClear extends SearchAction {

    public function execute() {
        try {

            $this->searchModel->clearSearchHistory();

            \Notification::success(LANG_ACTION_SEARCH_ADMINCLEAR_SUCCESS);

        } catch (\Exception $e) {
            \Notification::error(LANG_ACTION_SEARCH_ADMINCLEAR_ERROR);
        }

        $this->redirect(ADMIN_URL . '/search-history');
    }
}