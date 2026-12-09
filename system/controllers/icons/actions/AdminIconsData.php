<?php

namespace icons\actions;

class AdminIconsData {

    protected $controller;

    public function setController($controller) {
        $this->controller = $controller;
    }

    public function execute() {
        try {
            header('Content-Type: application/json');

            $icons = $this->getAllIcons();

            if (empty($icons)) {
                echo json_encode([
                    'success' => false,
                    'message' => LANG_ACTION_ICONS_ADMINICONSDATA_NOT_FOUND,
                    'data' => []
                ]);
                exit;
            }

            echo json_encode([
                'success' => true,
                'message' => LANG_ACTION_ICONS_ADMINICONSDATA_SUCCESS,
                'data' => $icons
            ]);

        } catch (\Exception $e) {
            \Logger::error(LANG_ACTION_ICONS_ADMINICONSDATA_ERROR . $e->getMessage());

            echo json_encode([
                'success' => false,
                'message' => LANG_ACTION_ICONS_ADMINICONSDATA_ERROR . $e->getMessage(),
                'data' => []
            ]);
        }
        exit;
    }

    private function getAllIcons() {
        $icons = [];

        $templates = $this->getAvailableTemplates();

        foreach ($templates as $template) {
            $iconsDir = TEMPLATES_PATH . '/' . $template . '/admin/icons/';

            if (!is_dir($iconsDir)) {
                continue;
            }

            $files = glob($iconsDir . '*.svg') ?: [];

            foreach ($files as $file) {
                $set = basename($file, '.svg');
                $content = file_get_contents($file);

                preg_match_all('/<symbol\s+id="([^"]+)"/', $content, $matches);

                if (!empty($matches[1])) {
                    $icons[$template][$set] = [
                        'name' => $set,
                        'template' => $template,
                        'path' => '/templates/' . $template . '/admin/icons/' . $set . '.svg',
                        'icons' => array_map(function($id) use ($set, $template) {
                            return [
                                'id' => $id,
                                'preview' => $this->getIconPreviewHtml($set, $id, $template)
                            ];
                        }, $matches[1])
                    ];
                }
            }
        }

        if (empty($icons)) {
            throw new \Exception(LANG_ACTION_ICONS_ADMINICONSDATA_NO_FILES);
        }

        return $icons;
    }

    private function getAvailableTemplates() {
        $templates = ['default'];

        $templatesDir = TEMPLATES_PATH;
        if (is_dir($templatesDir)) {
            $items = @scandir($templatesDir) ?: [];
            foreach ($items as $item) {
                if ($item !== '.' && $item !== '..' && is_dir($templatesDir . '/' . $item)) {
                    $templates[] = $item;
                }
            }
        }

        return array_unique($templates);
    }

    private function getIconPreviewHtml($set, $iconId, $template = 'default') {
        return sprintf(
            '<svg width="24" height="24" style="fill: #2d5f94;"><use href="%s#%s"/></svg>',
            BASE_URL . '/templates/' . $template . '/admin/icons/' . $set . '.svg',
            html($iconId)
        );
    }
}