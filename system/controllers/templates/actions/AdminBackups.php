<?php

namespace templates\actions;

class AdminBackups extends TemplatesAction {

    public function execute() {
        try {
            $theme = $this->getActiveTheme($_GET['theme'] ?? null);
            $relPath = (string)($_GET['file'] ?? '');
            [, $cleanRel] = $this->resolveSafeTemplateFile($theme, $relPath);

            $this->jsonResponse([
                'success' => true,
                'backups' => $this->getBackupsList($theme, $cleanRel),
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}