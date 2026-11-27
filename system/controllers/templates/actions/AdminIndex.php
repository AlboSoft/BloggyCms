<?php

namespace templates\actions;

class AdminIndex extends TemplatesAction {

    public function execute() {
        $locale = defined('CURRENT_LOCALE') ? CURRENT_LOCALE : 'ru_RU';
        $langFile = SYSTEM_PATH . '/languages/' . $locale . '/templates/default/admin/templates/index.php';
        if (!defined('LANG_TPL_EDITOR_TITLE') && is_file($langFile)) {
            require_once $langFile;
        }

        $title = defined('LANG_TPL_EDITOR_TITLE') ? LANG_TPL_EDITOR_TITLE : 'Редактор шаблонов';
        $dashTitle = defined('LANG_ADMIN_DASHBOARD') ? LANG_ADMIN_DASHBOARD : 'Dashboard';
        if (method_exists($this->controller, 'addBreadcrumb')) {
            $this->controller->addBreadcrumb($dashTitle, ADMIN_URL);
            $this->controller->addBreadcrumb($title);
        }

        $theme = $this->getActiveTheme($_GET['theme'] ?? null);
        $themes = $this->getAvailableThemes();
        $files = $this->listThemeFiles($theme);

        return $this->controller->render('admin/templates/index', [
            'pageTitle' => $title,
            'activeTheme' => $theme,
            'themes' => $themes,
            'files' => $files,
        ]);
    }
}