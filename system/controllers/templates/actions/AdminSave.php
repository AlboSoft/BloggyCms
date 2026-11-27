<?php

namespace templates\actions;

class AdminSave extends TemplatesAction {

    public function execute() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new \Exception('POST required');
            }
            if (!\CsrfToken::verifyRequest()) {
                throw new \Exception('Invalid CSRF token');
            }

            $theme = $this->getActiveTheme($_POST['theme'] ?? null);
            $relPath = (string)($_POST['file'] ?? '');
            $content = (string)($_POST['content'] ?? '');

            if (strlen($content) > self::MAX_FILE_SIZE) {
                throw new \Exception('Content exceeds 1 MB limit');
            }

            [$fullPath, $cleanRel, $ext] = $this->resolveSafeTemplateFile($theme, $relPath);

            if (!is_writable($fullPath)) {
                throw new \Exception('Template file is not writable');
            }

            if ($ext === 'php') {
                $this->validatePhpSyntax($content);
            }

            $backupMeta = null;
            $oldContent = (string)file_get_contents($fullPath);
            if ($oldContent !== $content) {
                $backupMeta = $this->createAutoBackup($theme, $cleanRel, $fullPath, 'save');
            }

            $tmpFile = $fullPath . '.tmp.' . bin2hex(random_bytes(4));
            if (file_put_contents($tmpFile, $content, LOCK_EX) === false) {
                throw new \Exception('Failed to write temporary template file');
            }
            if (!@rename($tmpFile, $fullPath)) {
                $directOk = (@file_put_contents($fullPath, $content, LOCK_EX) !== false);
                @unlink($tmpFile);
                if (!$directOk) {
                    throw new \Exception('Failed to write template file');
                }
            }

            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($fullPath, true);
            }
            if ($ext === 'css' && function_exists('clear_blocks_assets_cache')) {
                clear_blocks_assets_cache();
            }

            $this->jsonResponse([
                'success' => true,
                'message' => defined('LANG_TPL_EDITOR_SAVED_OK') ? LANG_TPL_EDITOR_SAVED_OK : 'Saved (auto-backup created)',
                'modified' => date('Y-m-d H:i:s', filemtime($fullPath)),
                'backup' => $backupMeta,
                'backups' => $this->getBackupsList($theme, $cleanRel),
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}