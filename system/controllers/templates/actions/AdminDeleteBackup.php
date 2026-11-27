<?php

namespace templates\actions;

class AdminDeleteBackup extends TemplatesAction {

    public function execute() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !\CsrfToken::verifyRequest()) {
                throw new \Exception('Invalid request');
            }

            $theme = $this->getActiveTheme($_POST['theme'] ?? null);
            $relPath = (string)($_POST['file'] ?? '');
            $backupId = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['backup_id'] ?? ''));

            [, $cleanRel] = $this->resolveSafeTemplateFile($theme, $relPath);
            $backupDir = $this->getBackupDir($theme, $cleanRel);

            if ($backupId !== '') {
                @unlink($backupDir . '/' . $backupId . '.bak');
                @unlink($backupDir . '/' . $backupId . '.json');
            }

            $this->jsonResponse([
                'success' => true,
                'backups' => $this->getBackupsList($theme, $cleanRel),
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}