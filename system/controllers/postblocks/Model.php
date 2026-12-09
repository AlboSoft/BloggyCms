<?php

class PostBlockModel {

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getByPost($postId) {
        $blocks = $this->db->fetchAll("
            SELECT * FROM post_blocks 
            WHERE post_id = ? 
            ORDER BY `order` ASC
        ", [$postId]);

        foreach ($blocks as &$block) {
            if (is_string($block['content'])) {
                $decoded = json_decode($block['content'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $block['content'] = $decoded;
                }
            }

            if (!empty($block['settings']) && is_string($block['settings'])) {
                $decoded = json_decode($block['settings'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $block['settings'] = $decoded;
                } else {
                    $block['settings'] = [];
                }
            } else {
                $block['settings'] = [];
            }
        }

        return $blocks;
    }

    public function getByPage($pageId) {
        $blocks = $this->db->fetchAll("
            SELECT * FROM page_blocks 
            WHERE page_id = ? 
            ORDER BY `order` ASC
        ", [$pageId]);

        foreach ($blocks as &$block) {
            $temp = $block['settings'];

            if (is_string($block['settings'])) {
                $cleaned = stripslashes($block['settings']);
                $decoded = json_decode($cleaned, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $block['settings'] = $decoded;
                }
            }

            if (is_string($block['content'])) {
                $decoded = json_decode($block['content'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $block['content'] = $decoded;
                } else {
                    $decoded = json_decode(stripslashes($block['content']), true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $block['content'] = $decoded;
                    }
                }
            }
        }

        return $blocks;
    }

    public function createForPost($postId, $type, $content, $settings = [], $order = 0) {
        $sql = "INSERT INTO post_blocks (post_id, type, content, settings, `order`) VALUES (?, ?, ?, ?, ?)";
        return $this->db->query($sql, [
            $postId,
            $type,
            is_array($content) ? json_encode($content, JSON_UNESCAPED_UNICODE) : $content,
            json_encode($settings, JSON_UNESCAPED_UNICODE),
            $order
        ]);
    }

    public function createForPage($pageId, $type, $content, $settings = [], $order = 0) {
        if (!is_array($content)) {
            if (is_string($content) && (strpos($content, '{') === 0 || strpos($content, '[') === 0)) {
                $decoded = json_decode($content, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $content = $decoded;
                } else {
                    $content = ['text' => $content];
                }
            } else {
                $content = ['text' => $content];
            }
        }

        foreach ($content as $key => $value) {
            if (is_string($value)) {
                $content[$key] = html_entity_decode($value, ENT_QUOTES, 'UTF-8');
            }
        }

        if (!is_array($settings)) {
            $settings = [];
        }

        $sql = "INSERT INTO page_blocks (page_id, type, content, settings, `order`) VALUES (?, ?, ?, ?, ?)";

        $contentJson = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $settingsJson = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $this->db->query($sql, [
            $pageId,
            $type,
            $contentJson,
            $settingsJson,
            $order
        ]);
    }

    public function deleteByPost($postId) {
        return $this->db->query("DELETE FROM post_blocks WHERE post_id = ?", [$postId]);
    }

    public function deleteByPage($pageId) {
        return $this->db->query("DELETE FROM page_blocks WHERE page_id = ?", [$pageId]);
    }

    public function updateOrder($blocks) {
        foreach ($blocks as $order => $blockId) {
            $this->db->query("UPDATE post_blocks SET `order` = ? WHERE id = ?", [$order, $blockId]);
        }
    }

    public function getById($id) {
        $block = $this->db->fetch("SELECT * FROM page_blocks WHERE id = ?", [$id]);

        if ($block) {
            if (is_string($block['content'])) {
                $decoded = json_decode($block['content'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $block['content'] = $decoded;
                }
            }

            if (!empty($block['settings']) && is_string($block['settings'])) {
                $decoded = json_decode($block['settings'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $block['settings'] = $decoded;
                } else {
                    $block['settings'] = [];
                }
            } else {
                $block['settings'] = [];
            }
        }

        return $block;
    }

    public function update($id, $data) {
        $sql = "UPDATE post_blocks SET type = ?, content = ?, settings = ?, `order` = ? WHERE id = ?";
        return $this->db->query($sql, [
            $data['type'],
            is_array($data['content']) ? json_encode($data['content'], JSON_UNESCAPED_UNICODE) : $data['content'],
            !empty($data['settings']) ? json_encode($data['settings'], JSON_UNESCAPED_UNICODE) : null,
            $data['order'],
            $id
        ]);
    }

    public function getBlockSettings($systemName) {
        $settings = $this->db->fetch(
            "SELECT * FROM post_block_settings WHERE system_name = ?",
            [$systemName]
        );

        if (!$settings) {
            return $this->createDefaultSettings($systemName);
        }

        $template = $settings['template'] ?? '';

        if (!empty($template) && is_string($template)) {
            if (strpos($template, '"') === 0) {
                $decoded = json_decode($template, true);
                if (json_last_error() === JSON_ERROR_NONE && is_string($decoded)) {
                    $template = $decoded;
                }
            }
            $template = stripslashes($template);
        }

        $result = [
            'enable_in_posts' => (bool)$settings['enable_in_posts'],
            'enable_in_pages' => (bool)$settings['enable_in_pages'],
            'allow_frontend' => isset($settings['allow_frontend']) ? (bool)$settings['allow_frontend'] : true,
            'frontend_groups' => $settings['frontend_groups'] ?? null,
            'template' => $template
        ];

        return $result;
    }

    public function updateBlockSettings($systemName, $settings) {
        try {
            $existing = $this->db->fetch(
                "SELECT * FROM post_block_settings WHERE system_name = ?",
                [$systemName]
            );

            $template = $settings['template'] ?? '';

            $templateToSave = $template;

            $allowFrontend = array_key_exists('allow_frontend', $settings)
                ? (int)(bool)$settings['allow_frontend']
                : (int)($existing['allow_frontend'] ?? 1);

            $frontendGroups = array_key_exists('frontend_groups', $settings)
                ? $settings['frontend_groups']
                : ($existing['frontend_groups'] ?? null);

            if ($existing) {
                $result = $this->db->query(
                    "UPDATE post_block_settings SET 
                    enable_in_posts = ?, 
                    enable_in_pages = ?, 
                    template = ?,
                    allow_frontend = ?,
                    frontend_groups = ?,
                    updated_at = CURRENT_TIMESTAMP 
                    WHERE system_name = ?",
                    [
                        $settings['enable_in_posts'] ? 1 : 0,
                        $settings['enable_in_pages'] ? 1 : 0,
                        $templateToSave,
                        $allowFrontend,
                        $frontendGroups,
                        $systemName
                    ]
                );

                return $result !== false;
            } else {
                $result = $this->db->query(
                    "INSERT INTO post_block_settings (system_name, enable_in_posts, enable_in_pages, template, allow_frontend, frontend_groups) 
                    VALUES (?, ?, ?, ?, ?, ?)",
                    [
                        $systemName,
                        $settings['enable_in_posts'] ? 1 : 0,
                        $settings['enable_in_pages'] ? 1 : 0,
                        $templateToSave,
                        $allowFrontend,
                        $frontendGroups
                    ]
                );

                return $result !== false;
            }
        } catch (Exception $e) {
            return false;
        }
    }

    private function createDefaultSettings($systemName) {
        $postBlockManager = new PostBlockManager($this->db);
        $block = $postBlockManager->getPostBlock($systemName);
        $blockInstance = $block['class'] ?? null;

        $defaultSettings = [
            'enable_in_posts' => $blockInstance ? $blockInstance->canUseInPosts() : true,
            'enable_in_pages' => $blockInstance ? $blockInstance->canUseInPages() : true,
            'template' => ''
        ];

        $this->db->query(
            "INSERT INTO post_block_settings (system_name, enable_in_posts, enable_in_pages, template) 
            VALUES (?, ?, ?, ?)",
            [
                $systemName,
                $defaultSettings['enable_in_posts'],
                $defaultSettings['enable_in_pages'],
                $defaultSettings['template']
            ]
        );

        return $defaultSettings;
    }

    public function getAllBlockSettings() {
        $settings = $this->db->fetchAll("SELECT * FROM post_block_settings");

        $result = [];
        foreach ($settings as $setting) {
            $result[$setting['system_name']] = [
                'enable_in_posts' => (bool)$setting['enable_in_posts'],
                'enable_in_pages' => (bool)$setting['enable_in_pages'],
                'allow_frontend' => isset($setting['allow_frontend']) ? (bool)$setting['allow_frontend'] : true,
                'frontend_groups' => $setting['frontend_groups'] ?? null,
                'template' => $setting['template'] ?? ''
            ];
        }

        return $result;
    }

    public function getBlockPresets($systemName) {
        return $this->db->fetchAll("
            SELECT * FROM post_block_presets 
            WHERE block_system_name = ? 
            ORDER BY preset_name ASC
        ", [$systemName]);
    }

    public function getPreset($id) {
        return $this->db->fetch("
            SELECT * FROM post_block_presets WHERE id = ?
        ", [$id]);
    }

    public function createPreset($systemName, $presetName, $presetTemplate) {
        return $this->db->query(
            "INSERT INTO post_block_presets (block_system_name, preset_name, preset_template) 
             VALUES (?, ?, ?)",
            [$systemName, $presetName, $presetTemplate]
        );
    }

    public function updatePreset($id, $presetName, $presetTemplate) {
        return $this->db->query(
            "UPDATE post_block_presets SET 
                preset_name = ?,
                preset_template = ?,
                updated_at = CURRENT_TIMESTAMP 
             WHERE id = ?",
            [$presetName, $presetTemplate, $id]
        );
    }

    public function deletePreset($id) {
        return $this->db->query("DELETE FROM post_block_presets WHERE id = ?", [$id]);
    }

    public function getPresetByName($systemName, $presetName) {
        return $this->db->fetch("
            SELECT * FROM post_block_presets 
            WHERE block_system_name = ? AND preset_name = ?
        ", [$systemName, $presetName]);
    }

    public function getPresetCounts(): array {
        $rows = $this->db->fetchAll(
            "SELECT block_system_name, COUNT(*) AS cnt FROM post_block_presets GROUP BY block_system_name"
        );

        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['block_system_name']] = (int)$row['cnt'];
        }

        return $counts;
    }

    public function getUsageCounts(): array {
        $usage = [];

        foreach ($this->db->fetchAll("SELECT type, COUNT(*) AS cnt FROM post_blocks GROUP BY type") as $row) {
            $usage[$row['type']]['posts'] = (int)$row['cnt'];
        }

        foreach ($this->db->fetchAll("SELECT type, COUNT(*) AS cnt FROM page_blocks GROUP BY type") as $row) {
            $usage[$row['type']]['pages'] = (int)$row['cnt'];
        }

        return $usage;
    }
}
