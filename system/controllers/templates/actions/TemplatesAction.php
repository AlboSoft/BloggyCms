<?php

namespace templates\actions;

abstract class TemplatesAction {

    protected $db;
    protected $params;
    protected $controller;

    protected const ALLOWED_EXTENSIONS = ['php', 'css', 'js', 'html', 'json', 'svg', 'txt'];
    protected const MAX_FILE_SIZE = 1048576; // 1 MB
    protected const MAX_BACKUPS_PER_FILE = 20;

    public function __construct($db, $params = []) {
        $this->db = $db;
        $this->params = $params;
    }

    public function setController($controller) {
        $this->controller = $controller;
    }

    abstract public function execute();

    protected function normalizeRealPath(string $path): ?string {
        $real = realpath($path);
        if ($real === false) {
            return null;
        }
        return rtrim(str_replace('\\', '/', $real), '/');
    }

    protected function getActiveTheme(?string $requested = null): string {
        $configured = class_exists('SettingsHelper') ? \SettingsHelper::get('site', 'site_template', '') : '';
        $fallback = defined('DEFAULT_TEMPLATE') ? DEFAULT_TEMPLATE : 'default';
        $theme = $requested ?: ($configured ?: $fallback);
        $theme = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$theme);
        if ($theme === '' || !is_dir(TEMPLATES_PATH . '/' . $theme . '/front')) {
            $theme = 'default';
        }
        return $theme;
    }

    protected function getAvailableThemes(): array {
        $themes = [];
        foreach (array_diff(@scandir(TEMPLATES_PATH) ?: [], ['.', '..']) as $entry) {
            if (preg_match('/^[a-zA-Z0-9_-]+$/', $entry) && is_dir(TEMPLATES_PATH . '/' . $entry . '/front')) {
                $themes[] = $entry;
            }
        }
        sort($themes);
        return $themes;
    }

    /**
    * Разрешает относительный путь ТОЛЬКО внутри templates/{theme}/front/
    */
    protected function resolveSafeTemplateFile(string $theme, string $relPath): array {
        $rel = ltrim(str_replace('\\', '/', trim($relPath)), '/');
        if ($rel === '' || strpos($rel, "\0") !== false || preg_match('#(^|/)\.\.(/|$)#', $rel)) {
            throw new \Exception('Invalid template file path');
        }

        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw new \Exception('Unsupported file extension');
        }

        $frontRootNorm = $this->normalizeRealPath(TEMPLATES_PATH . '/' . $theme . '/front');
        if ($frontRootNorm === null) {
            throw new \Exception('Theme frontend directory not found');
        }

        $rawFullPath = TEMPLATES_PATH . '/' . $theme . '/front/' . $rel;
        $realFile = realpath($rawFullPath);
        if ($realFile === false || !is_file($realFile) || is_link($realFile)) {
            throw new \Exception('Template file does not exist');
        }

        $realFileNorm = str_replace('\\', '/', $realFile);
        if (strpos($realFileNorm, $frontRootNorm . '/') !== 0) {
            throw new \Exception('Access outside theme frontend directory is forbidden');
        }

        return [$realFile, $rel, $ext];
    }

    /**
    * Сканирует дерево файлов внутри templates/{theme}/front/
    */
    protected function listThemeFiles(string $theme): array {
        $frontRoot = realpath(TEMPLATES_PATH . '/' . $theme . '/front');
        if ($frontRoot === false) {
            return [];
        }
        $frontRootNorm = rtrim(str_replace('\\', '/', $frontRoot), '/');

        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($frontRoot, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir() || $item->isLink()) {
                continue;
            }
            $ext = strtolower($item->getExtension());
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                continue;
            }
            $itemNorm = str_replace('\\', '/', $item->getPathname());
            $rel = ltrim(substr($itemNorm, strlen($frontRootNorm)), '/');
            $dirName = dirname($rel);
            $files[] = [
                'path' => $rel,
                'dir' => ($dirName === '.' || $dirName === '') ? '' : $dirName,
                'name' => basename($rel),
                'ext' => $ext,
                'size' => $item->getSize(),
                'modified' => date('Y-m-d H:i:s', $item->getMTime()),
            ];
        }

        usort($files, function($a, $b) {
            return strcmp($a['path'], $b['path']);
        });
        return $files;
    }

    /**
    * Проверяет синтаксис PHP-шаблона перед сохранением (учитывает Windows/mod_php, где PHP_BINARY может быть httpd.exe)
    */
    protected function validatePhpSyntax(string $code): void {
        if (!function_exists('exec')) {
            return;
        }
        $phpBin = '';
        if (defined('PHP_BINARY') && PHP_BINARY) {
            $base = strtolower(basename(str_replace('\\', '/', PHP_BINARY)));
            if (preg_match('/^php([0-9.]*)(\.exe)?$/', $base)) {
                $phpBin = PHP_BINARY;
            } elseif (defined('PHP_BINDIR') && PHP_BINDIR) {
                $winCandidate = rtrim(PHP_BINDIR, '/\\') . DIRECTORY_SEPARATOR . 'php.exe';
                $nixCandidate = rtrim(PHP_BINDIR, '/\\') . DIRECTORY_SEPARATOR . 'php';
                if (is_file($winCandidate)) {
                    $phpBin = $winCandidate;
                } elseif (is_file($nixCandidate)) {
                    $phpBin = $nixCandidate;
                }
            }
        }
        if ($phpBin === '') {
            return;
        }

        $tmpDir = defined('CACHE_DIR') ? CACHE_DIR : sys_get_temp_dir();
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }
        $tmpFile = rtrim($tmpDir, '/\\') . DIRECTORY_SEPARATOR . 'tpl_lint_' . bin2hex(random_bytes(8)) . '.php';
        if (@file_put_contents($tmpFile, $code) === false) {
            return;
        }
        try {
            $output = [];
            $exitCode = 0;
            @exec(escapeshellarg($phpBin) . ' -l ' . escapeshellarg($tmpFile) . ' 2>&1', $output, $exitCode);
            $msg = trim(implode("\n", $output));
            if ($exitCode !== 0 && preg_match('/(Parse error|Fatal error|Errors parsing)/i', $msg)) {
                $msg = str_replace($tmpFile, 'template', $msg);
                throw new \Exception('PHP syntax error: ' . $msg);
            }
        } finally {
            @unlink($tmpFile);
        }
    }

    protected function getBackupDir(string $theme, string $relPath): string {
        $safeTheme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);
        $hash = sha1($relPath);
        return BASE_PATH . '/system/backups/templates/' . $safeTheme . '/' . $hash;
    }

    protected function createAutoBackup(string $theme, string $relPath, string $fullPath, string $reason = 'save'): ?array {
        if (!is_file($fullPath)) {
            return null;
        }
        $backupDir = $this->getBackupDir($theme, $relPath);
        if (!is_dir($backupDir) && !@mkdir($backupDir, 0755, true) && !is_dir($backupDir)) {
            throw new \Exception('Cannot create template backup directory');
        }

        $content = (string)file_get_contents($fullPath);
        $id = date('Ymd_His') . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
        $bakFile = $backupDir . '/' . $id . '.bak';
        $metaFile = $backupDir . '/' . $id . '.json';

        if (file_put_contents($bakFile, $content, LOCK_EX) === false) {
            throw new \Exception('Failed to write automatic backup');
        }

        $meta = [
            'id' => $id,
            'theme' => $theme,
            'path' => $relPath,
            'created_at' => date('Y-m-d H:i:s'),
            'size' => strlen($content),
            'sha256' => substr(hash('sha256', $content), 0, 12),
            'author' => $_SESSION['username'] ?? 'admin',
            'reason' => $reason,
        ];
        file_put_contents($metaFile, json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);

        $this->pruneOldBackups($backupDir);
        return $meta;
    }

    protected function getBackupsList(string $theme, string $relPath): array {
        $backupDir = $this->getBackupDir($theme, $relPath);
        if (!is_dir($backupDir)) {
            return [];
        }
        $list = [];
        foreach (glob($backupDir . '/*.json') ?: [] as $metaFile) {
            $meta = json_decode((string)@file_get_contents($metaFile), true);
            $id = $meta['id'] ?? '';
            if (is_array($meta) && $id !== '' && is_file($backupDir . '/' . $id . '.bak')) {
                $list[] = $meta;
            }
        }
        usort($list, function($a, $b) {
            return strcmp($b['id'], $a['id']);
        });
        return $list;
    }

    private function pruneOldBackups(string $backupDir): void {
        $metas = glob($backupDir . '/*.json') ?: [];
        if (count($metas) <= self::MAX_BACKUPS_PER_FILE) {
            return;
        }
        rsort($metas);
        foreach (array_slice($metas, self::MAX_BACKUPS_PER_FILE) as $oldMeta) {
            $base = substr($oldMeta, 0, -5);
            @unlink($oldMeta);
            @unlink($base . '.bak');
        }
    }

    protected function jsonResponse(array $payload, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
}