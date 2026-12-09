<?php

namespace users\actions\groups;

class AdminGroupPermissions extends AdminGroupAction {

    public function execute() {
        try {

            $id = $this->params['id'] ?? null;
            if (!$id) {
                throw new \Exception(LANG_ACTION_USERS_ADMINGROUPPERMISSIONS_NO_ID);
            }

            $group = $this->userModel->getGroupById($id);
            if (!$group) {
                throw new \Exception(LANG_ACTION_USERS_ADMINGROUPPERMISSIONS_GROUP_NOT_FOUND);
            }

            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINGROUPPERMISSIONS_BREADCRUMB_DASHBOARD, ADMIN_URL);
            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINGROUPPERMISSIONS_BREADCRUMB_GROUPS, ADMIN_URL . '/user-groups');
            $this->addBreadcrumb(sprintf(LANG_ACTION_USERS_ADMINGROUPPERMISSIONS_BREADCRUMB_EDIT, $group['name']), ADMIN_URL . '/user-groups/edit/' . $id);
            $this->addBreadcrumb(LANG_ACTION_USERS_ADMINGROUPPERMISSIONS_BREADCRUMB_PERMISSIONS);

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handlePostRequest($id);
                return;
            }

            $this->renderPermissionsForm($group);

        } catch (\Exception $e) {
            \Notification::error($e->getMessage());
            $this->redirect(ADMIN_URL . '/user-groups');
        }
    }

    private function handlePostRequest($id) {

        $permissions = $_POST['permissions'] ?? [];

        $this->userModel->updateGroupPermissions($id, $permissions);

        \Notification::success(LANG_ACTION_USERS_ADMINGROUPPERMISSIONS_SUCCESS);
        $this->redirect(ADMIN_URL . '/user-groups');
    }

    private function renderPermissionsForm($group) {
        $allPermissions = $this->loadAllPermissions();
        $groupPermissions = $this->userModel->getGroupPermissions($group['id']);

        $this->render('admin/user-groups/permissions', [
            'group' => $group,
            'allPermissions' => $allPermissions,
            'groupPermissions' => $groupPermissions,
            'pageTitle' => LANG_ACTION_USERS_ADMINGROUPPERMISSIONS_PAGE_TITLE
        ]);
    }

    private function loadAllPermissions() {
        $permissions = [];

        $controllersPath = ROOT_PATH . '/system/controllers';

        $permissionFiles = glob($controllersPath . '/*/permissions.php') ?: [];

        foreach ($permissionFiles as $file) {
            if (file_exists($file) && is_readable($file)) {

                $controllerPermissions = include $file;

                if (!is_array($controllerPermissions) || empty($controllerPermissions)) {
                    continue;
                }

                $controllerKey = basename(dirname($file));
                $meta = $this->getControllerMeta($controllerKey);

                $permissions[$controllerKey] = [
                    'name' => $meta['name'],
                    'icon' => $meta['icon'],
                    'permissions' => $controllerPermissions
                ];
            }
        }

        uasort($permissions, function ($a, $b) {
            return strcasecmp((string)$a['name'], (string)$b['name']);
        });

        return $permissions;
    }

    private function getControllerMeta($controllerKey) {
        $icons = [
            'comments' => 'chat-left-text',
            'posts' => 'file-earmark-text',
            'profile' => 'person-badge',
            'users' => 'people',
            'categories' => 'folder2-open',
            'tags' => 'tags',
            'pages' => 'files',
            'seo' => 'search',
            'auth' => 'shield-lock',
            'settings' => 'gear',
            'menu' => 'list',
            'notifications' => 'bell',
        ];

        $fallbackNames = [
            'comments' => 'Комментарии',
            'posts' => 'Посты блога',
            'profile' => 'Профили пользователей',
            'users' => 'Пользователи',
            'categories' => 'Категории',
            'tags' => 'Теги',
            'pages' => 'Страницы',
            'seo' => 'SEO Модуль',
            'auth' => 'Авторизация / Регистрация',
        ];

        $name = '';
        $manifestFile = ROOT_PATH . '/system/controllers/' . $controllerKey . '/manifest.php';

        if (is_file($manifestFile)) {
            try {
                if (class_exists('ConstantHelper')) {
                    ConstantHelper::ensureFileConstants($manifestFile);
                }
                $manifest = @include $manifestFile;
                if (is_array($manifest) && !empty($manifest['name']) && is_string($manifest['name'])) {
                    $name = trim($manifest['name']);
                }
            } catch (\Throwable $e) {
                $name = '';
            }
        }

        if ($name === '') {
            $constantName = 'LANG_CONTROLLER_' . strtoupper(str_replace(['-', ' '], '_', $controllerKey)) . '_MANIFEST_NAME';
            if (defined($constantName)) {
                $name = constant($constantName);
            } elseif (isset($fallbackNames[$controllerKey])) {
                $name = $fallbackNames[$controllerKey];
            } else {
                $name = ucfirst(str_replace('_', ' ', $controllerKey));
            }
        }

        return [
            'name' => $name,
            'icon' => $icons[$controllerKey] ?? 'shield-check'
        ];
    }
}