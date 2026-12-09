<?php

namespace pages\actions;

class AdminDelete extends PageAction {

    protected $id;

    public function setId($id) {
        $this->id = $id;
    }

    public function execute() {

        if (!$this->validatePageId()) {
            return;
        }

        $this->deletePage();

        $this->redirect(ADMIN_URL . '/pages');
    }

    private function validatePageId() {
        if (!$this->id) {
            \Notification::error(LANG_ACTION_PAGES_ADMINDELETE_ID_NOT_SPECIFIED);
            $this->redirect(ADMIN_URL . '/pages');
            return false;
        }
        return true;
    }

    private function deletePage() {
        try {
            $this->pageModel->delete($this->id);

            \Notification::success(LANG_ACTION_PAGES_ADMINDELETE_SUCCESS);

        } catch (\Exception $e) {
            \Notification::error(LANG_ACTION_PAGES_ADMINDELETE_ERROR);

            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                \Notification::error(LANG_ACTION_PAGES_ADMINDELETE_DETAILS . $e->getMessage());
            }
        }
    }

    private function handleAccessDenied() {
        \Notification::error(LANG_ACTION_PAGES_ADMINDELETE_ACCESS_DENIED);
        $this->redirect(ADMIN_URL . '/login');
    }
}