<?php

namespace addons\actions;

class AdminUpload extends AddonAction {

    const TEMP_DIR = UPLOADS_PATH . '/temp_addon/';

    private const ALLOWED_TARGET_PREFIXES = [
        'system/controllers/',
        'system/fields/',
        'system/html_blocks/',
        'system/post_blocks/',
        'system/helpers/',
        'system/languages/',
        'templates/',
        'uploads/',
    ];

    private const PROTECTED_PREFIXES = [
        'system/core/',
        'system/config/',
        'install/',
        '.git/',
    ];

    private const CORE_ALLOWED_PREFIXES = [
        'system/',
        'templates/',
    ];

    private const CORE_PROTECTED_PATHS = [
        'system/config/config.php',
        'system/config/database.php',
        'system/config/install.lock',
        'system/config/addons/',
        'system/logs/',
        'system/backups/',
        'system/temp/',
        'uploads/',
        'cache/',
        'install/',
        'update/',
        '.git/',
    ];

    private const CORE_ALLOWED_ROOT_FILES = [
        'index.php',
        '.htaccess',
    ];

    public function execute() {
        header('Content-Type: application/json; charset=UTF-8');

        $rollbackState = null;

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INVALID_METHOD);
            }

            if (!\CsrfToken::verifyRequest()) {
                throw new \Exception('Invalid CSRF token');
            }

            if (!isset($_FILES['addon_file']) || $_FILES['addon_file']['error'] !== UPLOAD_ERR_OK) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_FILE_NOT_UPLOADED);
            }

            $file = $_FILES['addon_file'];
            $fileInfo = pathinfo($file['name']);
            if (strtolower($fileInfo['extension'] ?? '') !== 'zip') {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INVALID_FORMAT);
            }

            $maxSize = 50 * 1024 * 1024;
            if ($file['size'] > $maxSize) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_FILE_TOO_LARGE);
            }

            if (!\FileUpload::isZip($file['tmp_name'])) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INVALID_FORMAT);
            }

            $this->createTempDir();

            $zipPath = self::TEMP_DIR . 'package.zip';
            if (!move_uploaded_file($file['tmp_name'], $zipPath)) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_SAVE_ERROR);
            }

            $extractPath = self::TEMP_DIR . 'extracted/';
            self::safeExtractZip($zipPath, $extractPath);

            $this->validatePackageStructure($extractPath);
            $packageInfo = $this->parsePackageIni($extractPath . 'package.ini');
            $this->validatePackageType($packageInfo, $extractPath);

            $isCore = $packageInfo['type'] === 'core';

            if ($isCore) {
                $this->validateVersionForCore($packageInfo);

                if (empty($_POST['confirm_core'])) {
                    throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_CORE_CONFIRM_REQUIRED);
                }
            } elseif ($packageInfo['type'] === 'update') {
                $this->validateVersionForUpdate($packageInfo);
            } else {
                $this->validateVersionForInstall($packageInfo);
            }

            $filesRoot = $extractPath . 'files/';
            $relativeFiles = $this->collectAndValidatePackageFiles($filesRoot, $isCore);

            $rollbackState = [
                'created_files' => [],
                'created_dirs' => [],
                'backed_up_files' => [],
                'backup_dir' => self::TEMP_DIR . 'backup/',
            ];

            try {
                $this->deployFilesWithBackup($filesRoot, $relativeFiles, $rollbackState);
                $this->executeInstallScript($extractPath, $packageInfo);

                if ($isCore) {
                    $this->finalizeCoreUpdate($packageInfo, $relativeFiles, $rollbackState);
                } else {
                    $this->registerPackage($packageInfo);
                    $this->saveAddonManifest($packageInfo, $relativeFiles, $extractPath);
                }
            } catch (\Throwable $installErr) {
                $this->rollbackChanges($rollbackState);
                throw $installErr;
            }

            $this->cleanupTempDir();

            echo json_encode([
                'success' => true,
                'message' => LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_SUCCESS,
                'package' => $packageInfo
            ]);

        } catch (\Throwable $e) {
            $this->cleanupTempDir();
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public static function safeExtractZip(string $zipPath, string $extractPath): void {
        if (!class_exists('ZipArchive')) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_NO_ZIPARCHIVE);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_CANT_OPEN_ZIP);
        }

        try {
            if ($zip->numFiles > 2000) {
                throw new \Exception('Archive contains too many files (max 2000)');
            }

            $maxUncompressed = 100 * 1024 * 1024;
            $totalSize = 0;

            if (!is_dir($extractPath) && !mkdir($extractPath, 0755, true) && !is_dir($extractPath)) {
                throw new \Exception('Cannot create extraction directory');
            }
            $realExtractRoot = realpath($extractPath);
            if ($realExtractRoot === false) {
                throw new \Exception('Invalid extraction directory');
            }
            $realExtractRoot = rtrim(str_replace('\\', '/', $realExtractRoot), '/');

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (!is_array($stat)) {
                    throw new \Exception('Corrupted archive entry');
                }
                $entryName = str_replace('\\', '/', (string)$stat['name']);

                if ($entryName === '' ||
                    strpos($entryName, "\0") !== false ||
                    strpos($entryName, '/') === 0 ||
                    preg_match('#^[a-zA-Z]:#', $entryName) ||
                    preg_match('#(^|/)\.\.(/|$)#', $entryName)) {
                    throw new \Exception('Unsafe path detected in archive: ' . $entryName);
                }

                $unixMode = (($stat['external_attributes'] ?? 0) >> 16) & 0170000;
                if ($unixMode === 0120000) {
                    throw new \Exception('Symbolic links are not allowed in addon archive');
                }

                $totalSize += (int)($stat['size'] ?? 0);
                if ($totalSize > $maxUncompressed) {
                    throw new \Exception('Archive uncompressed size exceeds limit (100 MB)');
                }

                $targetPath = $realExtractRoot . '/' . ltrim($entryName, '/');
                if (substr($entryName, -1) === '/') {
                    if (!is_dir($targetPath) && !mkdir($targetPath, 0755, true) && !is_dir($targetPath)) {
                        throw new \Exception('Cannot create directory during extraction');
                    }
                    continue;
                }

                $parentDir = dirname($targetPath);
                if (!is_dir($parentDir) && !mkdir($parentDir, 0755, true) && !is_dir($parentDir)) {
                    throw new \Exception('Cannot create parent directory during extraction');
                }
                $realParent = realpath($parentDir);
                $realParentNorm = $realParent !== false ? rtrim(str_replace('\\', '/', $realParent), '/') : '';
                if ($realParent === false || ($realParentNorm !== $realExtractRoot && strpos($realParentNorm . '/', $realExtractRoot . '/') !== 0)) {
                    throw new \Exception('Archive path escapes extraction directory');
                }

                $stream = $zip->getStream($stat['name']);
                if (!$stream) {
                    throw new \Exception('Failed to read entry from archive');
                }
                $out = fopen($targetPath, 'wb');
                if (!$out) {
                    fclose($stream);
                    throw new \Exception('Failed to write extracted file');
                }
                stream_copy_to_stream($stream, $out);
                fclose($out);
                fclose($stream);
            }
        } finally {
            $zip->close();
        }
    }

    private function collectAndValidatePackageFiles(string $filesRoot, bool $isCore = false): array {
        $relativeFiles = [];
        $realRoot = realpath($filesRoot);
        if ($realRoot === false) {
            return [];
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realRoot, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isLink()) {
                throw new \Exception('Symbolic links are not allowed');
            }
            if ($item->isDir()) {
                continue;
            }
            $rel = ltrim(str_replace('\\', '/', substr($item->getPathname(), strlen($realRoot))), '/');
            $isRootFile = in_array($rel, self::CORE_ALLOWED_ROOT_FILES, true);

            if ($rel === '' || preg_match('#(^|/)\.\.(/|$)#', $rel) ||
                (strpos($rel, '.') === 0 && !$isRootFile)) {
                throw new \Exception('Forbidden file path in package: ' . $rel);
            }

            if ($isCore) {

                foreach (self::CORE_PROTECTED_PATHS as $protected) {
                    if (strpos($rel, $protected) === 0) {
                        throw new \Exception('Core package cannot modify protected path: ' . $protected);
                    }
                }

                $allowed = $isRootFile;
                if (!$allowed) {
                    foreach (self::CORE_ALLOWED_PREFIXES as $prefix) {
                        if (strpos($rel, $prefix) === 0) {
                            $allowed = true;
                            break;
                        }
                    }
                }
                if (!$allowed) {
                    throw new \Exception('Target path is outside allowed core directories: ' . $rel);
                }
            } else {
                foreach (self::PROTECTED_PREFIXES as $protected) {
                    if (strpos($rel, $protected) === 0) {
                        throw new \Exception('Package cannot modify protected directory: ' . $protected);
                    }
                }

                $allowed = false;
                foreach (self::ALLOWED_TARGET_PREFIXES as $prefix) {
                    if (strpos($rel, $prefix) === 0) {
                        $allowed = true;
                        break;
                    }
                }
                if (!$allowed) {
                    throw new \Exception('Target path is outside allowed addon directories: ' . $rel);
                }
            }

            if (strpos($rel, 'uploads/') === 0 &&
                preg_match('/\.(?:php\d*|phtml|phar|phps|cgi|pl|py|sh|htaccess)$/i', $rel)) {
                throw new \Exception('Executable files are not allowed inside uploads/: ' . $rel);
            }

            $relativeFiles[] = $rel;
        }

        return $relativeFiles;
    }

    private function deployFilesWithBackup(string $filesRoot, array $relativeFiles, array &$rollbackState): void {
        $realBase = realpath(BASE_PATH);
        if ($realBase === false) {
            throw new \Exception('Invalid BASE_PATH');
        }
        $realBase = rtrim(str_replace('\\', '/', $realBase), '/');

        foreach ($relativeFiles as $rel) {
            $src = rtrim($filesRoot, '/\\') . '/' . $rel;
            $dst = $realBase . '/' . $rel;
            $dstDir = dirname($dst);

            $missingDirs = [];
            $probe = $dstDir;
            while (!is_dir($probe) && $probe !== $realBase && strlen($probe) > strlen($realBase)) {
                $missingDirs[] = $probe;
                $probe = dirname($probe);
            }
            if (!empty($missingDirs)) {
                if (!mkdir($dstDir, 0755, true) && !is_dir($dstDir)) {
                    throw new \Exception('Failed to create destination directory');
                }
                foreach (array_reverse($missingDirs) as $createdDir) {
                    $rollbackState['created_dirs'][] = $createdDir;
                }
            }

            $realDstDir = realpath($dstDir);
            $realDstNorm = $realDstDir !== false ? rtrim(str_replace('\\', '/', $realDstDir), '/') : '';
            if ($realDstDir === false || ($realDstNorm !== $realBase && strpos($realDstNorm . '/', $realBase . '/') !== 0)) {
                throw new \Exception('Destination escapes BASE_PATH');
            }

            if (is_file($dst)) {
                $backupPath = $rollbackState['backup_dir'] . $rel;
                $backupParent = dirname($backupPath);
                if (!is_dir($backupParent)) {
                    mkdir($backupParent, 0755, true);
                }
                if (!copy($dst, $backupPath)) {
                    throw new \Exception('Failed to back up existing file: ' . $rel);
                }
                $rollbackState['backed_up_files'][$rel] = $backupPath;
            } else {
                $rollbackState['created_files'][] = $dst;
            }

            if (!copy($src, $dst)) {
                throw new \Exception('Failed to copy addon file: ' . $rel);
            }

            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($dst, true);
            }
        }
    }

    private function rollbackChanges(?array $rollbackState): void {
        if (!$rollbackState) {
            return;
        }
        $realBase = realpath(BASE_PATH);
        if ($realBase === false) {
            return;
        }

        foreach ($rollbackState['created_files'] as $createdFile) {
            if (is_file($createdFile)) {
                @unlink($createdFile);
            }
        }

        foreach ($rollbackState['backed_up_files'] as $rel => $backupPath) {
            if (is_file($backupPath)) {
                $dst = $realBase . '/' . $rel;
                @copy($backupPath, $dst);
            }
        }

        foreach (array_reverse($rollbackState['created_dirs']) as $dir) {
            if (is_dir($dir)) {
                @rmdir($dir);
            }
        }
    }

    private function saveAddonManifest(array $packageInfo, array $relativeFiles, string $extractPath): void {
        $sysName = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$packageInfo['system_name']);
        if ($sysName === '') {
            return;
        }
        $manifestDir = BASE_PATH . '/system/config/addons';
        if (!is_dir($manifestDir)) {
            @mkdir($manifestDir, 0755, true);
        }

        $existingFiles = [];
        $manifestFile = $manifestDir . '/' . $sysName . '.json';
        if (is_file($manifestFile)) {
            $oldData = json_decode((string)@file_get_contents($manifestFile), true);
            if (is_array($oldData['installed_files'] ?? null)) {
                $existingFiles = $oldData['installed_files'];
            }
        }

        $mergedFiles = array_values(array_unique(array_merge($existingFiles, $relativeFiles)));
        $manifestData = [
            'system_name' => $sysName,
            'title' => $packageInfo['title'],
            'version_string' => $packageInfo['version_string'],
            'update_url' => $packageInfo['update_url'] ?? ($packageInfo['author_url'] ?? null),
            'installed_files' => $mergedFiles,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        @file_put_contents($manifestFile, json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

        if (is_file($extractPath . 'uninstall.php')) {
            @copy($extractPath . 'uninstall.php', $manifestDir . '/' . $sysName . '.uninstall.php');
        }
    }

    private function createTempDir() {
        if (is_dir(self::TEMP_DIR)) {
            $this->deleteDirectory(self::TEMP_DIR);
        }
        mkdir(self::TEMP_DIR, 0755, true);
        mkdir(self::TEMP_DIR . 'extracted/', 0755, true);
        mkdir(self::TEMP_DIR . 'backup/', 0755, true);
    }

    private function deleteDirectory($dir) {
        if (!is_dir($dir)) {
            return;
        }
        $files = array_diff(@scandir($dir) ?: [], ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path) && !is_link($path)) {
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function cleanupTempDir() {
        if (is_dir(self::TEMP_DIR)) {
            $this->deleteDirectory(self::TEMP_DIR);
        }
    }

    private function validatePackageStructure($path) {
        if (!is_dir($path . 'files/')) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_MISSING_FILES_DIR);
        }
        if (!file_exists($path . 'package.ini')) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_MISSING_PACKAGE_INI);
        }
    }

    public function parsePackageIni($iniPath) {
        $content = file_get_contents($iniPath);
        if (!$content) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_CANT_READ_INI);
        }

        $data = parse_ini_string($content, true, INI_SCANNER_RAW);
        if ($data === false) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INVALID_INI_FORMAT);
        }

        if (!isset($data['info']) || empty($data['info']['title'])) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_MISSING_TITLE);
        }

        $title = trim($data['info']['title']);
        if (strlen($title) > 64) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_TITLE_TOO_LONG);
        }

        $explicitSysName = trim((string)($data['info']['system_name'] ?? ''));
        $systemName = $explicitSysName !== ''
            ? preg_replace('/[^a-z0-9_-]/', '-', strtolower($explicitSysName))
            : $this->generateSystemName($title);
        $systemName = trim((string)$systemName, '-');
        if ($systemName === '') {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_MISSING_TITLE);
        }

        if (!isset($data['version']['major'], $data['version']['minor'], $data['version']['build'])) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_MISSING_VERSION);
        }

        $versionMajor = (int)$data['version']['major'];
        $versionMinor = (int)$data['version']['minor'];
        $versionBuild = (int)$data['version']['build'];
        $versionString = "{$versionMajor}.{$versionMinor}.{$versionBuild}";

        $result = [
            'system_name' => $systemName,
            'title' => $title,
            'version_major' => $versionMajor,
            'version_minor' => $versionMinor,
            'version_build' => $versionBuild,
            'version_string' => $versionString,
            'version_date' => $data['version']['date'] ?? date('Y-m-d'),
            'type' => null,
            'author_name' => $data['author']['name'] ?? null,
            'author_url' => $data['author']['url'] ?? null,
            'author_email' => $data['author']['email'] ?? null,
            'update_url' => $data['info']['update_url'] ?? ($data['update']['url'] ?? null),
            'description' => null
        ];

        if (isset($data['description']['text'])) {
            $result['description'] = is_array($data['description']['text'])
                ? implode("\n", $data['description']['text'])
                : $data['description']['text'];
        }

        if (isset($data['core'])) {

            $result['type'] = 'core';
            $result['core_info'] = $data['core'];
        } elseif (isset($data['install'])) {
            $result['type'] = 'install';
            $result['install_info'] = $data['install'];
        } elseif (isset($data['update'])) {
            $result['type'] = 'update';
            $result['update_info'] = $data['update'];
        } else {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_MISSING_INSTALL_OR_UPDATE);
        }

        if ($result['type'] === 'core') {
            if (empty($data['core']['update'])) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INVALID_CORE_TYPE);
            }
            $from = trim((string)($data['core']['from'] ?? ''));
            $to = trim((string)($data['core']['to'] ?? ''));
            if ($from === '' || $to === '') {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_CORE_MISSING_VERSIONS);
            }
            if ($to !== $versionString) {
                throw new \Exception(sprintf(
                    LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_CORE_VERSION_MISMATCH,
                    $to,
                    $versionString
                ));
            }
            $result['core_from'] = $from;
            $result['core_to'] = $to;
        } elseif ($result['type'] === 'install') {
            if (empty($data['install']['type']) || $data['install']['type'] !== 'install') {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INVALID_INSTALL_TYPE);
            }
        } else {
            if (empty($data['update']['type']) || $data['update']['type'] !== 'update') {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INVALID_UPDATE_TYPE);
            }
            if (empty($data['update']['version'])) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_MISSING_UPDATE_VERSION);
            }
        }

        return $result;
    }

    private function generateSystemName($title) {
        $name = mb_strtolower($title, 'UTF-8');
        $cyr = [
            'а','б','в','г','д','е','ё','ж','з','и','й','к','л','м','н','о','п',
            'р','с','т','у','ф','х','ц','ч','ш','щ','ъ','ы','ь','э','ю','я',
            ' ', '_', '.', ',', '(', ')', '[', ']', '{', '}', '!', '@', '#', '$', '%', '^', '&', '*', '+', '='
        ];
        $lat = [
            'a','b','v','g','d','e','yo','zh','z','i','y','k','l','m','n','o','p',
            'r','s','t','u','f','h','ts','ch','sh','sht','a','i','y','e','yu','ya',
            '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-'
        ];
        $name = str_replace($cyr, $lat, $name);
        $name = preg_replace('/[^a-z0-9_-]/', '-', $name);
        $name = preg_replace('/-+/', '-', $name);
        return trim($name, '-');
    }

    private function validatePackageType($packageInfo, $path) {
        $hasInstallPhp = file_exists($path . 'install.php');
        if ($packageInfo['type'] === 'install' && !$hasInstallPhp) {
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INSTALL_REQUIRES_INSTALL_PHP);
        }
    }

    private function validateVersionForInstall($packageInfo) {
        if ($this->addonModel->exists($packageInfo['system_name'])) {
            throw new \Exception(sprintf(
                LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_ALREADY_INSTALLED,
                $packageInfo['title']
            ));
        }
    }

    private function validateVersionForCore($packageInfo) {
        $from = (string)($packageInfo['core_from'] ?? '');
        $to = (string)($packageInfo['core_to'] ?? '');

        if (!version_compare($to, $from, '>')) {
            throw new \Exception(sprintf(
                LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_CORE_NOT_NEWER,
                $from,
                $to
            ));
        }

        $current = class_exists('VersionHelper') ? (string)\VersionHelper::getVersion() : '';
        if ($current !== '' && $from !== $current) {
            throw new \Exception(sprintf(
                LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_CORE_FROM_MISMATCH,
                $from,
                $current
            ));
        }
    }

    private function finalizeCoreUpdate(array &$packageInfo, array $relativeFiles, array $rollbackState): void {
        $to = (string)$packageInfo['core_to'];
        $from = (string)$packageInfo['core_from'];

        $this->syncCoreVersion($packageInfo);
        $opcacheCleared = $this->clearOpcache();
        $backupDir = $this->storeCoreBackup($packageInfo, $rollbackState);

        $logDir = BASE_PATH . '/system/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = sprintf(
            "[%s] ядро %s -> %s, файлов: %d, opcache: %s, бэкап: %s\n",
            date('Y-m-d H:i:s'),
            $from,
            $to,
            count($relativeFiles),
            $opcacheCleared ? 'сброшен' : 'недоступен',
            $backupDir !== '' ? $backupDir : '—'
        );
        @file_put_contents($logDir . '/core_updates.log', $line, FILE_APPEND | LOCK_EX);

        $packageInfo['core_backup_path'] = $backupDir;
        $packageInfo['core_opcache_cleared'] = $opcacheCleared;
    }

    private function clearOpcache(): bool {
        if (!function_exists('opcache_reset')) {
            return false;
        }

        return (bool)@opcache_reset();
    }

    private function syncCoreVersion(array $packageInfo): void {
        $file = BASE_PATH . '/system/config/version.ini';
        $major = (int)$packageInfo['version_major'];
        $minor = (int)$packageInfo['version_minor'];
        $patch = (int)$packageInfo['version_build'];

        if (is_file($file)) {
            $data = @parse_ini_file($file, true);
            if (is_array($data) && isset($data['version'])) {
                $v = $data['version'];
                if ((int)($v['major'] ?? -1) === $major &&
                    (int)($v['minor'] ?? -1) === $minor &&
                    (int)($v['patch'] ?? -1) === $patch) {
                    return;
                }
            }
        }

        $content = "[version]\n"
            . "major = {$major}\n"
            . "minor = {$minor}\n"
            . "patch = {$patch}\n"
            . "suffix = \"\"\n"
            . "build = " . (int)($packageInfo['version_build']) . "\n"
            . "date = " . date('Y-m-d') . "\n"
            . "name = \"Stable\"\n";

        if (is_file($file)) {
            $backup = BASE_PATH . '/system/backups/version-' . date('Ymd-His') . '.ini';
            if (!is_dir(dirname($backup))) {
                @mkdir(dirname($backup), 0755, true);
            }
            @copy($file, $backup);
        }

        @file_put_contents($file, $content, LOCK_EX);
    }

    private function storeCoreBackup(array $packageInfo, array $rollbackState): string {
        $source = $rollbackState['backup_dir'] ?? '';
        if ($source === '' || !is_dir($source)) {
            return '';
        }

        $target = BASE_PATH . '/system/backups/core-' . $packageInfo['core_to'] . '-' . date('Ymd-His');
        if (!@mkdir($target, 0755, true) && !is_dir($target)) {
            return '';
        }

        $copied = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            $rel = ltrim(str_replace('\\', '/', substr($item->getPathname(), strlen($source))), '/');
            if ($rel === '') {
                continue;
            }
            $dest = $target . '/' . $rel;
            if ($item->isDir()) {
                if (!is_dir($dest)) {
                    @mkdir($dest, 0755, true);
                }
                continue;
            }
            if (!is_dir(dirname($dest))) {
                @mkdir(dirname($dest), 0755, true);
            }
            if (@copy($item->getPathname(), $dest)) {
                $copied++;
            }
        }

        @file_put_contents(
            $target . '/README.txt',
            "Резервная копия файлов перед обновлением ядра.\n"
            . "Версия до обновления: {$packageInfo['core_from']}\n"
            . "Версия после обновления: {$packageInfo['core_to']}\n"
            . "Дата: " . date('Y-m-d H:i:s') . "\n"
            . "Скопировано файлов: {$copied}\n\n"
            . "Откат: скопируйте содержимое этого каталога в корень сайта,\n"
            . "затем верните system/config/version.ini к прежней версии.\n"
        );

        return $target;
    }

    private function validateVersionForUpdate($packageInfo) {
        $installedVersion = $this->addonModel->getInstalledVersion($packageInfo['system_name']);
        if (!$installedVersion) {
            throw new \Exception(sprintf(
                LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_NOT_INSTALLED,
                $packageInfo['title']
            ));
        }
        $versionFrom = $packageInfo['update_info']['version'] ?? null;
        if ($versionFrom && $versionFrom !== $installedVersion) {
            throw new \Exception(sprintf(
                LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_VERSION_MISMATCH,
                $installedVersion,
                $versionFrom
            ));
        }
    }

    private function executeInstallScript($path, $packageInfo) {
        $installFile = $path . 'install.php';
        if (!file_exists($installFile)) {
            return;
        }

        $db = $this->db;
        $package = $packageInfo;

        ob_start();
        try {
            $getPrefix = function() use ($db) {
                return $db->getPrefix();
            };
            $installResult = (function($db, $package, $getPrefix) use ($installFile) {
                return require $installFile;
            })($db, $package, $getPrefix);

            $output = ob_get_clean();
            if ($output && class_exists('Logger')) {
                \Logger::info('Install script output: ' . $output);
            }
            if ($installResult === false) {
                throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INSTALL_SCRIPT_FAILED);
            }
        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                @ob_end_clean();
            }
            throw new \Exception(LANG_CONTROLLER_ADDONS_ACTION_UPLOAD_INSTALL_SCRIPT_ERROR . $e->getMessage());
        }
    }

    private function registerPackage($packageInfo) {
        if ($packageInfo['type'] === 'update') {
            $this->addonModel->update($packageInfo['system_name'], $packageInfo);
        } else {
            $this->addonModel->register($packageInfo);
        }
    }
}