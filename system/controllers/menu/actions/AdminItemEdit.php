<?php

namespace menu\actions;

class AdminItemEdit extends MenuAction {

    public function execute() {
        $itemId = rawurldecode((string)($this->params['id'] ?? ''));

        if ($itemId === '') {
            \Notification::error(LANG_ACTION_MENU_ADMINITEMEDIT_ITEM_ID_NOT_SPECIFIED);
            $this->redirect(ADMIN_URL . '/menu');
            return;
        }

        $menu = $this->menuModel->findMenuByItemId($itemId);

        if (!$menu) {
            \Notification::error(LANG_ACTION_MENU_ADMINITEMEDIT_ITEM_NOT_FOUND);
            $this->redirect(ADMIN_URL . '/menu');
            return;
        }

        $itemData = $this->findItemData($menu['id'], $itemId);

        if (!$itemData) {
            \Notification::error(LANG_ACTION_MENU_ADMINITEMEDIT_ITEM_NOT_FOUND);
            $this->redirect(ADMIN_URL . '/menu/items/' . $menu['id']);
            return;
        }

        $this->addBreadcrumb(LANG_ACTION_MENU_ADMINITEMEDIT_BREADCRUMB_DASHBOARD, ADMIN_URL);
        $this->addBreadcrumb(LANG_ACTION_MENU_ADMINITEMEDIT_BREADCRUMB_MENU, ADMIN_URL . '/menu');
        $this->addBreadcrumb(html($menu['name']), ADMIN_URL . '/menu/edit/' . $menu['id']);
        $this->addBreadcrumb(LANG_ACTION_MENU_ADMINITEMEDIT_BREADCRUMB_ITEMS, ADMIN_URL . '/menu/items/' . $menu['id']);
        $this->addBreadcrumb(LANG_ACTION_MENU_ADMINITEMEDIT_BREADCRUMB_EDIT . html($itemData['title']));
        $this->setPageTitle(LANG_ACTION_MENU_ADMINITEMEDIT_PAGE_TITLE);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePostRequest($menu['id'], $itemId);
            return;
        }

        $this->renderForm($menu, $itemId, $itemData);
    }

    private function findItemData($menuId, $itemId) {
        $flatItems = $this->menuModel->getFlatStructure($menuId);

        foreach ($flatItems as $item) {
            if ((string)$item['id'] === (string)$itemId) {
                return $item;
            }
        }

        return null;
    }

    private function handlePostRequest($menuId, $itemId) {
        try {

            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!\CsrfToken::verify($csrfToken, 'menu_item')) {
                throw new \Exception(LANG_ACTION_MENU_ADMINITEMEDIT_INVALID_CSRF);
            }

            $this->validateItemData($_POST);

            $itemData = $this->prepareItemData($_POST);

            $result = $this->menuModel->updateMenuItem($menuId, $itemId, $itemData);

            if ($result) {
                \Notification::success(LANG_ACTION_MENU_ADMINITEMEDIT_SUCCESS);
                $this->redirect(ADMIN_URL . '/menu/items/' . $menuId);
            } else {
                throw new \Exception(LANG_ACTION_MENU_ADMINITEMEDIT_SAVE_ERROR);
            }

        } catch (\Exception $e) {
            \Notification::error($e->getMessage());
            $this->renderForm($this->menuModel->getById($menuId), $itemId, null, $_POST);
        }
    }

    private function validateItemData($data) {
        if (empty(trim($data['title']))) {
            throw new \Exception(LANG_ACTION_MENU_ADMINITEMEDIT_TITLE_REQUIRED);
        }

        if (empty(trim($data['url']))) {
            throw new \Exception(LANG_ACTION_MENU_ADMINITEMEDIT_URL_REQUIRED);
        }

        if (mb_strlen($data['title']) > 100) {
            throw new \Exception(LANG_ACTION_MENU_ADMINITEMEDIT_TITLE_TOO_LONG);
        }

        if (mb_strlen($data['url']) > 255) {
            throw new \Exception(LANG_ACTION_MENU_ADMINITEMEDIT_URL_TOO_LONG);
        }

        if (!empty($data['class']) && mb_strlen($data['class']) > 50) {
            throw new \Exception(LANG_ACTION_MENU_ADMINITEMEDIT_CLASS_TOO_LONG);
        }
    }

    private function prepareItemData($data) {
        $itemData = [
            'title' => trim($data['title']),
            'url' => trim($data['url']),
            'target' => $data['target'] ?? '_self'
        ];

        if (!empty($data['description'])) {
            $itemData['description'] = trim($data['description']);
        }

        if (!empty($data['class'])) {
            $itemData['class'] = trim($data['class']);
        }

        if (!empty($data['icon_id']) && !empty($data['icon_set'])) {
            $itemData['icon'] = [
                'id' => $data['icon_id'],
                'set' => $data['icon_set'],
                'size' => (int)($data['icon_size'] ?? 20),
                'color' => $data['icon_color'] ?? '#000000'
            ];
        }

        if (isset($data['icon_only'])) {
            $itemData['icon_only'] = !empty($data['icon_only']) && $data['icon_only'] == 1;
        } else {
            $itemData['icon_only'] = false;
        }

        if (isset($data['is_extra'])) {
            $itemData['is_extra'] = !empty($data['is_extra']) && $data['is_extra'] == 1;
        } else {
            $itemData['is_extra'] = false;
        }

        $visibility = [];
        if (!empty($data['show_to_groups']) && is_array($data['show_to_groups'])) {
            $visibility['show_to_groups'] = array_filter($data['show_to_groups']);
        }
        if (!empty($data['hide_from_groups']) && is_array($data['hide_from_groups'])) {
            $visibility['hide_from_groups'] = array_filter($data['hide_from_groups']);
        }
        if (!empty($visibility)) {
            $itemData['visibility'] = $visibility;
        }

        return $itemData;
    }

    private function renderForm($menu, $itemId, $itemData = null, $formData = []) {
        $groups = $this->getUserGroups();

        $currentData = $formData ?: [
            'title' => $itemData['title'] ?? '',
            'url' => $itemData['url'] ?? '',
            'description' => $itemData['description'] ?? '',
            'class' => $itemData['class'] ?? '',
            'target' => $itemData['target'] ?? '_self',
            'parent_id' => $itemData['parent_id'] ?? '',
            'icon' => $itemData['icon'] ?? null,
            'icon_only' => $itemData['icon_only'] ?? false,
            'is_extra' => $itemData['is_extra'] ?? false,
            'show_to_groups' => isset($itemData['visibility']) && is_array($itemData['visibility']) && isset($itemData['visibility']['show_to_groups'])
                ? $itemData['visibility']['show_to_groups']
                : [],
            'hide_from_groups' => isset($itemData['visibility']) && is_array($itemData['visibility']) && isset($itemData['visibility']['hide_from_groups'])
                ? $itemData['visibility']['hide_from_groups']
                : []
        ];

        $this->render('admin/menu/item_form', [
            'menu' => $menu,
            'itemId' => $itemId,
            'groups' => $groups,
            'formData' => $currentData,
            'isEdit' => true,
            'pageTitle' => LANG_ACTION_MENU_ADMINITEMEDIT_PAGE_TITLE,
            'csrf_token' => \CsrfToken::generate('menu_item')
        ]);
    }
}