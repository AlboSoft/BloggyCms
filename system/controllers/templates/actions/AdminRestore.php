<?php

namespace templates\actions;

class AdminRestore extends TemplatesAction {

    public function execute() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !\CsrfToken::verifyRequest()) {
                throw new \Exception('Invalid request');
            }

            $theme = $this->getActiveTheme($_POST['theme'] ?? null);
            $relPath = (string)($_POST['file'] ?? '');
            $backupId = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['backup_id'] ?? ''));

            [$fullPath, $cleanRel, $ext] = $this->resolveSafeTemplateFile($theme, $relPath);
            $backupDir = $this->getBackupDir($theme, $cleanRel);
            $bakFile = $backupDir . '/' . $backupId . '.bak';

            if ($backupId === '' || !is_file($bakFile)) {
                throw new \Exception('Backup not found');
            }

            $restoredContent = (string)file_get_contents($bakFile);
            if ($ext === 'php') {
                $this->validatePhpSyntax($restoredContent);
            }

            $this->createAutoBackup($theme, $cleanRel, $fullPath, 'pre-restore');

            $tmpFile = $fullPath . '.tmp.' . bin2hex(random_bytes(4));
            if (file_put_contents($tmpFile, $restoredContent, LOCK_EX) === false) {
                throw new \Exception('Failed to write temporary restore file');
            }
            if (!@rename($tmpFile, $fullPath)) {
                $directOk = (@file_put_contents($fullPath, $restoredContent, LOCK_EX) !== false);
                @unlink($tmpFile);
                if (!$directOk) {
                    throw new \Exception('Failed to restore template file');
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
                'message' => defined('LANG_TPL_EDITOR_RESTORED_OK') ? LANG_TPL_EDITOR_RESTORED_OK : 'Restored from backup',
                'content' => $restoredContent,
                'modified' => date('Y-m-d H:i:s', filemtime($fullPath)),
                'backups' => $this->getBackupsList($theme, $cleanRel),
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}