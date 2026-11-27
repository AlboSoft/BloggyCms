<?php

namespace addons\actions;

/**
* Действие проверки обновлений для установленных пакетов дополнений
* @package addons\actions
*/
class AdminCheckUpdates extends AddonAction {

    public function execute() {
        header('Content-Type: application/json; charset=UTF-8');

        try {
            $addons = $this->addonModel->getAll();
            $updates = [];

            foreach ($addons as $addon) {
                $updateInfo = $this->checkForUpdate($addon);
                if ($updateInfo !== null) {
                    $updates[] = $updateInfo;
                }
            }

            echo json_encode([
                'success' => true,
                'updates' => $updates,
                'checked_count' => count($addons),
                'has_updates' => !empty($updates)
            ]);

        } catch (\Throwable $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
    * Проверяет наличие новой версии пакета через update_url манифеста или GitHub Releases репозитория автора
    */
    private function checkForUpdate(array $addon): ?array {
        $sysName = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($addon['system_name'] ?? ''));
        $currentVersion = (string)($addon['version_string'] ?? '0.0.0');

        $updateUrl = null;
        $manifestFile = BASE_PATH . '/system/config/addons/' . $sysName . '.json';
        if ($sysName !== '' && is_file($manifestFile)) {
            $manifest = json_decode((string)@file_get_contents($manifestFile), true);
            if (!empty($manifest['update_url']) && is_string($manifest['update_url'])) {
                $updateUrl = trim($manifest['update_url']);
            }
        }

        if (!$updateUrl && !empty($addon['author_url'])) {
            $updateUrl = trim((string)$addon['author_url']);
        }

        if (!$updateUrl) {
            return null;
        }

        if (preg_match('#^https://github\.com/([a-zA-Z0-9_.-]+/[a-zA-Z0-9_.-]+?)(?:\.git|/.*)?$#i', $updateUrl, $m)) {
            $apiUrl = 'https://api.github.com/repos/' . $m[1] . '/releases/latest';
            $release = \VersionHelper::fetchJson($apiUrl, 4);
            if (is_array($release) && !empty($release['tag_name'])) {
                $latestVersion = ltrim(trim((string)$release['tag_name']), 'vV');
                if (\VersionHelper::isNewerVersion($latestVersion, $currentVersion)) {
                    return [
                        'id' => (int)$addon['id'],
                        'system_name' => $sysName,
                        'title' => $addon['title'],
                        'current_version' => $currentVersion,
                        'latest_version' => $latestVersion,
                        'download_url' => (string)($release['html_url'] ?? $updateUrl),
                        'changelog' => (string)($release['body'] ?? ''),
                    ];
                }
            }
            return null;
        }

        // Произвольный HTTPS JSON-эндпоинт обновлений пакета: {"version": "1.2.0", "download_url": "...", "changelog": "..."}
        if (preg_match('#^https://#i', $updateUrl)) {
            $meta = \VersionHelper::fetchJson($updateUrl, 4);
            $latestVersion = ltrim(trim((string)($meta['version'] ?? ($meta['latest_version'] ?? ''))), 'vV');
            if ($latestVersion !== '' && \VersionHelper::isNewerVersion($latestVersion, $currentVersion)) {
                return [
                    'id' => (int)$addon['id'],
                    'system_name' => $sysName,
                    'title' => $addon['title'],
                    'current_version' => $currentVersion,
                    'latest_version' => $latestVersion,
                    'download_url' => (string)($meta['download_url'] ?? $updateUrl),
                    'changelog' => (string)($meta['changelog'] ?? ''),
                ];
            }
        }

        return null;
    }
}