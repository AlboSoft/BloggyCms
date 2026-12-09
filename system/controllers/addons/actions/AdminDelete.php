<?php

namespace addons\actions;

class AdminDelete extends AddonAction {

    private const PROTECTED_SYSTEM_NAMES = [
        'bloggycms',
        'bloggycms-manager',
        'core',
    ];

    private const PROTECTED_CORE_CONTROLLERS = [
        'addons', 'admin', 'archive', 'auth', 'categories', 'comments', 'controllers',
        'debug', 'docs', 'fields', 'fragments', 'home', 'html_blocks', 'icons',
        'language', 'login_attempt', 'menu', 'notifications', 'pages', 'postblocks',
        'posts', 'profile', 'search', 'seo', 'settings', 'tags', 'users', 'templates'
    ];

    public function execute() {
        $id = $this->params['id'] ?? null;

        if (!$id) {
            \Notification::error(LANG_CONTROLLER_ADDONS_ACTION_DELETE_ID_NOT_SPECIFIED);
            $this->redirect(ADMIN_URL . '/addons');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !\CsrfToken::verifyRequest()) {
            \Notification::error('Invalid CSRF token');
            $this->redirect(ADMIN_URL . '/addons');
            return;
        }

        try {
            $addon = $this->addonModel->getById($id);

            if (!$addon) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_DELETE_NOT_FOUND);
            }

            $sysName = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($addon['system_name'] ?? ''));

            if (in_array($sysName, self::PROTECTED_SYSTEM_NAMES, true)) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_DELETE_PROTECTED_PACKAGE);
            }

            $this->runUninstallScript($sysName, $addon);

            $this->removeInstalledFiles($sysName);

            $this->addonModel->delete($id);

            \Notification::success(sprintf(LANG_CONTROLLER_ADDONS_ACTION_DELETE_SUCCESS, html($addon['title'])));

        } catch (\Throwable $e) {
            \Notification::error(LANG_CONTROLLER_ADDONS_ACTION_DELETE_ERROR . $e->getMessage());
        }

        $this->redirect(ADMIN_URL . '/addons');
    }

    private function runUninstallScript(string $sysName, array $addon): void {
        if ($sysName === '') {
            return;
        }
        $candidates = [
            BASE_PATH . '/system/config/addons/' . $sysName . '.uninstall.php',
            BASE_PATH . '/system/controllers/' . $sysName . '/uninstall.php',
        ];
        foreach ($candidates as $uninstallFile) {
            if (is_file($uninstallFile)) {
                $db = $this->db;
                $package = $addon;
                $getPrefix = function() use ($db) {
                    return $db->getPrefix();
                };
                ob_start();
                try {
                    (function($db, $package, $getPrefix) use ($uninstallFile) {
                        return require $uninstallFile;
                    })($db, $package, $getPrefix);
                    ob_end_clean();
                } catch (\Throwable $e) {
                    if (ob_get_level() > 0) {
                        @ob_end_clean();
                    }
                    throw new \Exception('Uninstall script failed: ' . $e->getMessage());
                }
                break;
            }
        }
    }

    private function removeInstalledFiles(string $sysName): void {
        if ($sysName === '') {
            return;
        }
        $realBase = realpath(BASE_PATH);
        if ($realBase === false) {
            return;
        }
        $realBase = rtrim(str_replace('\\', '/', $realBase), '/');

        $manifestDir = $realBase . '/system/config/addons';
        $manifestFile = $manifestDir . '/' . $sysName . '.json';
        $uninstallSaved = $manifestDir . '/' . $sysName . '.uninstall.php';
        $dirsToClean = [];

        if (is_file($manifestFile)) {
            $manifest = json_decode((string)@file_get_contents($manifestFile), true);
            $files = is_array($manifest['installed_files'] ?? null) ? $manifest['installed_files'] : [];
            foreach ($files as $rel) {
                $rel = ltrim(str_replace('\\', '/', (string)$rel), '/');
                if ($rel === '' ||
                    preg_match('#(^|/)\.\.(/|$)#', $rel) ||
                    strpos($rel, 'system/core/') === 0 ||
                    strpos($rel, 'system/config/') === 0) {
                    continue;
                }
                $fullPath = $realBase . '/' . $rel;
                if (is_file($fullPath)) {
                    $realParent = realpath(dirname($fullPath));
                    $realParentNorm = $realParent !== false ? rtrim(str_replace('\\', '/', $realParent), '/') : '';
                    if ($realParent !== false && strpos($realParentNorm . '/', $realBase . '/') === 0) {
                        @unlink($fullPath);
                        $dirsToClean[$realParent] = true;
                    }
                }
            }
            @unlink($manifestFile);
        } elseif (!in_array($sysName, self::PROTECTED_CORE_CONTROLLERS, true)) {
            $addonControllerDir = $realBase . '/system/controllers/' . $sysName;
            if (is_dir($addonControllerDir)) {
                $this->deleteDirectoryRecursive($addonControllerDir);
            }
        }

        if (is_file($uninstallSaved)) {
            @unlink($uninstallSaved);
        }

        $dirList = array_keys($dirsToClean);
        usort($dirList, function($a, $b) { return strlen($b) - strlen($a); });
        foreach ($dirList as $dir) {
            $probe = $dir;
            while ($probe !== $realBase && strlen($probe) > strlen($realBase) && is_dir($probe)) {
                $entries = array_diff(@scandir($probe) ?: [], ['.', '..']);
                if (!empty($entries)) {
                    break;
                }
                @rmdir($probe);
                $probe = dirname($probe);
            }
        }
    }

    private function deleteDirectoryRecursive(string $dir): void {
        if (!is_dir($dir)) {
            return;
        }
        foreach (array_diff(@scandir($dir) ?: [], ['.', '..']) as $entry) {
            $path = $dir . '/' . $entry;
            if (is_dir($path) && !is_link($path)) {
                $this->deleteDirectoryRecursive($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}