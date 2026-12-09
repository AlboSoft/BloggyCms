<?php

namespace postblocks\actions;

class AdminGetPresets extends PostBlockAction {

    public function execute() {

        header('Content-Type: application/json');

        try {

            $input = json_decode(file_get_contents('php://input'), true);
            $systemName = $input['system_name'] ?? $_GET['system_name'] ?? '';

            if (empty($systemName)) {
                throw new \Exception(LANG_ACTION_POSTBLOCKS_ADMINGETPRESETS_SYSTEM_NAME_NOT_SPECIFIED);
            }

            $presets = $this->postBlockModel->getBlockPresets($systemName);

            echo json_encode([
                'success' => true,
                'presets' => $presets
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}