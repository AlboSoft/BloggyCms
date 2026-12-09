<?php

namespace postblocks\actions;

class AdminGetTemplate extends PostBlockAction {

    public function execute() {

        header('Content-Type: application/json');

        try {
            $systemName = $_GET['system_name'] ?? '';

            if (empty($systemName)) {
                throw new \Exception(LANG_ACTION_POSTBLOCKS_ADMINGETTEMPLATE_SYSTEM_NAME_NOT_SPECIFIED);
            }

            $postBlock = $this->postBlockManager->getPostBlock($systemName);
            if (!$postBlock || !$postBlock['class']) {
                throw new \Exception(LANG_ACTION_POSTBLOCKS_ADMINGETTEMPLATE_BLOCK_NOT_FOUND);
            }

            $template = $postBlock['class']->getTemplateWithShortcodes();

            echo json_encode([
                'success' => true,
                'template' => $template
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}