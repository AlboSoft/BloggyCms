<?php

namespace pages\actions;

class AdminIndex extends PageAction {

    public function execute() {

        $this->addBreadcrumb(LANG_ACTION_PAGES_ADMININDEX_BREADCRUMB_DASHBOARD, ADMIN_URL);
        $this->addBreadcrumb(LANG_ACTION_PAGES_ADMININDEX_BREADCRUMB_PAGES);

        try {
            $pages = $this->loadPages();

            $this->renderPageList($pages);

        } catch (\Exception $e) {
            $this->handleLoadError($e);
        }
    }

    private function loadPages() {
        return $this->pageModel->getWithHierarchy();
    }

    private function renderPageList($pages) {
        $this->render('admin/pages/index', [
            'pages' => $pages,
            'pageTitle' => LANG_ACTION_PAGES_ADMININDEX_PAGE_TITLE
        ]);
    }

    private function handleAccessDenied() {
        \Notification::error(LANG_ACTION_PAGES_ADMININDEX_ACCESS_DENIED);
        $this->redirect(ADMIN_URL . '/login');
    }

    private function handleLoadError($e) {
        \Notification::error(LANG_ACTION_PAGES_ADMININDEX_LOAD_ERROR);

        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            \Notification::error(LANG_ACTION_PAGES_ADMININDEX_DETAILS . $e->getMessage());
        }

        $this->redirect(ADMIN_URL);
    }
}