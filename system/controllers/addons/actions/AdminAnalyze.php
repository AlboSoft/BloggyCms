<?php

namespace addons\actions;

class AdminAnalyze extends AddonAction {

    const TEMP_DIR = UPLOADS_PATH . '/temp_analyze/';

    public function execute() {
        header('Content-Type: application/json');

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_INVALID_METHOD);
            }

            if (!\CsrfToken::verifyRequest()) {
                throw new \Exception('Invalid CSRF token');
            }

            if (!isset($_FILES['addon_file']) || $_FILES['addon_file']['error'] !== UPLOAD_ERR_OK) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_FILE_NOT_UPLOADED);
            }

            $file = $_FILES['addon_file'];

            $fileInfo = pathinfo($file['name']);
            if (strtolower($fileInfo['extension'] ?? '') !== 'zip' || !\FileUpload::isZip($file['tmp_name'])) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_INVALID_FORMAT);
            }

            if (is_dir(self::TEMP_DIR)) {
                $this->deleteDirectory(self::TEMP_DIR);
            }
            mkdir(self::TEMP_DIR, 0755, true);

            $zipPath = self::TEMP_DIR . 'package.zip';
            if (!move_uploaded_file($file['tmp_name'], $zipPath)) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_SAVE_ERROR);
            }

            $extractPath = self::TEMP_DIR . 'extracted/';
            $this->extractZip($zipPath, $extractPath);

            if (!file_exists($extractPath . 'package.ini')) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_NO_PACKAGE_INI);
            }

            $packageInfo = $this->parsePackageIni($extractPath . 'package.ini');

            if ($packageInfo['type'] === 'core') {
                $packageInfo = $this->describeCorePackage($packageInfo);
                $this->deleteDirectory(self::TEMP_DIR);

                echo json_encode([
                    'success' => true,
                    'package' => $packageInfo
                ]);
                return;
            }

            $isInstalled = $this->addonModel->exists($packageInfo['system_name']);
            if ($isInstalled) {
                $installedVersion = $this->addonModel->getInstalledVersion($packageInfo['system_name']);
                $packageInfo['is_installed'] = true;
                $packageInfo['installed_version'] = $installedVersion;

                if ($packageInfo['type'] === 'update') {
                    $versionFrom = $packageInfo['update_info']['version'] ?? null;
                    if ($versionFrom && $versionFrom !== $installedVersion) {
                        $packageInfo['update_available'] = false;
                        $packageInfo['update_error'] = sprintf(LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_VERSION_REQUIRED, $versionFrom, $installedVersion);
                    } else {
                        $packageInfo['update_available'] = true;
                    }
                } else {
                    $packageInfo['update_available'] = false;
                    $packageInfo['update_error'] = LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_ALREADY_INSTALLED;
                }
            } else {
                $packageInfo['is_installed'] = false;
            }

            $this->deleteDirectory(self::TEMP_DIR);

            echo json_encode([
                'success' => true,
                'package' => $packageInfo
            ]);

        } catch (\Exception $e) {
            $this->deleteDirectory(self::TEMP_DIR);

            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    private function extractZip($zipPath, $extractPath) {
        AdminUpload::safeExtractZip($zipPath, $extractPath);
    }

    private function deleteDirectory($dir) {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(@scandir($dir) ?: [], ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }

    private function parsePackageIni($iniPath) {
        $uploader = new AdminUpload($this->db);
        return $uploader->parsePackageIni($iniPath);
    }

    private function describeCorePackage(array $packageInfo) {
        $current = class_exists('VersionHelper') ? (string)\VersionHelper::getVersion() : '';
        $from = (string)($packageInfo['core_from'] ?? '');
        $to = (string)($packageInfo['core_to'] ?? '-');

        $packageInfo['is_installed'] = false;
        $packageInfo['update_available'] = false;
        $packageInfo['requires_confirmation'] = true;
        $packageInfo['current_version'] = $current;

        if ($current === '') {
            $packageInfo['core_error'] = LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_CORE_UNKNOWN_VERSION;
            return $packageInfo;
        }

        if ($from !== $current) {
            $packageInfo['core_error'] = sprintf(
                LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_CORE_FROM_MISMATCH,
                $from,
                $current
            );
            return $packageInfo;
        }

        if (!version_compare($to, $from, '>')) {
            $packageInfo['core_error'] = sprintf(
                LANG_CONTROLLER_ADDONS_ACTION_ANALYZE_CORE_NOT_NEWER,
                $from,
                $to
            );
            return $packageInfo;
        }

        $packageInfo['update_available'] = true;
        return $packageInfo;
    }
}
