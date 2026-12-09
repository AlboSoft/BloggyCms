<?php

namespace icons\actions;

class AdminIndex {

    protected $controller;
    protected $breadcrumbs;
    protected $pageTitle;

    public function setController($controller) {
        $this->controller = $controller;
        $this->breadcrumbs = new \BreadcrumbsManager();
        $this->pageTitle = '';
        \BreadcrumbsHelper::setManager($this->breadcrumbs);
    }

    protected function addBreadcrumb($title, $url = null) {
        $this->breadcrumbs->add($title, $url);
        return $this;
    }

    protected function setPageTitle($title) {
        $this->pageTitle = $title;
        return $this;
    }

    public function execute() {
        $this->addBreadcrumb(LANG_ACTION_ICONS_ADMININDEX_BREADCRUMB_DASHBOARD, ADMIN_URL);
        $this->addBreadcrumb(LANG_ACTION_ICONS_ADMININDEX_BREADCRUMB_ICONS);
        $this->setPageTitle(LANG_ACTION_ICONS_ADMININDEX_PAGE_TITLE);

        $icons = $this->getAllIcons();

        $this->render('admin/icons/index', [
            'icons' => $icons,
            'pageTitle' => LANG_ACTION_ICONS_ADMININDEX_PAGE_TITLE
        ]);
    }

    private function getAllIcons() {
        $icons = [];
        $iconsDir = TEMPLATES_PATH . '/default/admin/icons/';

        $files = glob($iconsDir . '*.svg') ?: [];

        foreach ($files as $file) {
            $set = basename($file, '.svg');
            $content = file_get_contents($file);

            preg_match_all('/<symbol\s+id="([^"]+)"/', $content, $matches);

            if (!empty($matches[1])) {
                $icons[$set] = [
                    'name' => $set,
                    'count' => count($matches[1]),
                    'icons' => array_map(function($id) use ($set) {
                        return [
                            'id' => $id,
                            'preview' => bloggy_icon($set, $id, '48 48'),
                            'code' => "<?php echo bloggy_icon('{$set}', '{$id}'); ?>"
                        ];
                    }, $matches[1])
                ];
            }
        }

        return $icons;
    }

    protected function render($template, $data = []) {
        if ($this->controller) {
            if (!isset($data['breadcrumbs'])) {
                $data['breadcrumbs'] = $this->breadcrumbs;
            }
            if (!isset($data['title']) && $this->pageTitle) {
                $data['title'] = $this->pageTitle;
            }
            $this->controller->render($template, $data);
        } else {
            throw new \Exception('Controller not set for Action');
        }
    }
}