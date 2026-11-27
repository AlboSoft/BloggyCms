<?php

namespace templates\actions;

class AdminRead extends TemplatesAction {

    public function execute() {
        try {
            $theme = $this->getActiveTheme($_GET['theme'] ?? null);
            $relPath = (string)($_GET['file'] ?? '');
            [$fullPath, $cleanRel, $ext] = $this->resolveSafeTemplateFile($theme, $relPath);

            if (filesize($fullPath) > self::MAX_FILE_SIZE) {
                throw new \Exception('File exceeds maximum editable size (1 MB)');
            }

            $content = (string)file_get_contents($fullPath);
            $backups = $this->getBackupsList($theme, $cleanRel);

            $this->jsonResponse([
                'success' => true,
                'theme' => $theme,
                'path' => $cleanRel,
                'ext' => $ext,
                'content' => $content,
                'modified' => date('Y-m-d H:i:s', filemtime($fullPath)),
                'backups' => $backups,
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}