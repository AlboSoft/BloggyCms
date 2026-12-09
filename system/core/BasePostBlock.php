<?php

abstract class BasePostBlock {

    abstract public function getName(): string;

    abstract public function getSystemName(): string;

    abstract public function getDescription(): string;

    public function getIcon(): string {
        return 'square';
    }

    public function getAuthor(): string {
        return 'BloggyCMS';
    }

    public function getVersion(): string {
        return '1.0.0';
    }

    public function getTemplateWithShortcodes(): string {
        return $this->getEditorHtml([], []);
    }

    abstract public function getSettingsForm($currentSettings = []): string;

    abstract public function getContentForm($currentContent = []): string;

    abstract public function getEditorHtml($settings = [], $content = []): string;

    public function processFrontend($content, $settings = []): string {
        $content = $this->validateAndNormalizeContent($content);
        $settings = $this->validateAndNormalizeSettings($settings);

        $template = $this->getTemplateForRendering($settings);

        return bloggy_icons_html($this->renderWithTemplate($content, $settings, $template));
    }

    protected function getBlockSettings(): array {

        static $cache = [];

        $systemName = $this->getSystemName();

        if (!isset($cache[$systemName])) {
            try {
                $db = Database::getInstance();
                $model = new PostBlockModel($db);
                $cache[$systemName] = $model->getBlockSettings($systemName);
            } catch (Exception $e) {
                $cache[$systemName] = [
                    'enable_in_posts' => true,
                    'enable_in_pages' => true,
                    'template' => $this->getTemplateWithShortcodes()
                ];
            }
        }

        return $cache[$systemName];
    }

    protected function getTemplateForRendering($settings): string {
        $presetId = $settings['preset_id'] ?? null;

        if ($presetId !== null && $presetId !== '' && (int)$presetId > 0) {
            $preset = $this->getPresetCached((int)$presetId);
            if ($preset) {
                $normalized = $this->normalizeTemplateMarkup($preset['preset_template'] ?? '');
                if ($normalized !== '') {
                    return $normalized;
                }
            }
        }

        if (!empty($settings['template']) && is_string($settings['template'])) {
            $normalized = $this->normalizeTemplateMarkup($settings['template']);
            if ($normalized !== '') {
                return $normalized;
            }
        }

        $blockSettings = $this->getBlockSettings();

        if (!empty($blockSettings['template']) && is_string($blockSettings['template'])) {
            $normalized = $this->normalizeTemplateMarkup($blockSettings['template']);
            if ($normalized !== '') {
                return $normalized;
            }
        }

        return $this->getTemplateWithShortcodes();
    }

    public function normalizeTemplateMarkup($template): string {
        if (!is_string($template)) {
            return '';
        }

        $template = trim($template);

        if ($template === '') {
            return '';
        }

        if (strlen($template) > 1 && $template[0] === '"' && substr($template, -1) === '"') {
            $decoded = json_decode($template, true);
            if (is_string($decoded)) {
                $template = trim($decoded);
            }
        }

        if (preg_match('/\\\\[rnt\"\\\\]/', $template)) {
            $template = stripslashes($template);
        }

        return trim($template);
    }

    protected function getPresetCached(int $presetId): ?array {
        static $cache = [];

        if (!isset($cache[$presetId])) {
            $preset = $this->getPreset($presetId);
            $cache[$presetId] = is_array($preset) ? $preset : null;
        }

        return $cache[$presetId];
    }

    public function getAvailablePresets() {
        try {
            $db = Database::getInstance();
            $postBlockModel = new PostBlockModel($db);
            return $postBlockModel->getBlockPresets($this->getSystemName());
        } catch (Exception $e) {
            return [];
        }
    }

    public function getPreset($presetId) {
        try {
            $db = Database::getInstance();
            $postBlockModel = new PostBlockModel($db);
            return $postBlockModel->getPreset($presetId);
        } catch (Exception $e) {
            return null;
        }
    }

    public function getPresetSelector($currentSettings = []): string {
        $presets = $this->getAvailablePresets();
        $currentPresetId = $currentSettings['preset_id'] ?? '';

        if (empty($presets)) {
            return '';
        }

        ob_start();
        ?>
        <div class="mb-4">
            <label class="form-label"><?php echo LANG_CORE_BASEPOSTBLOCK_PRESET_SELECTOR_LABEL; ?></label>
            <select name="settings[preset_id]" class="form-select preset-selector" 
                    data-block-system-name="<?= html($this->getSystemName()) ?>">
                <option value=""><?php echo LANG_CORE_BASEPOSTBLOCK_PRESET_SELECTOR_NO_PRESET; ?></option>
                <?php foreach ($presets as $preset) { ?>
                    <option value="<?= $preset['id'] ?>" 
                            <?= $currentPresetId == $preset['id'] ? 'selected' : '' ?>
                            data-template="<?= html($preset['preset_template']) ?>">
                        <?= html($preset['preset_name']) ?>
                    </option>
                <?php } ?>
            </select>
            <div class="form-text">
                <?php echo LANG_CORE_BASEPOSTBLOCK_PRESET_SELECTOR_HINT; ?>
            </div>
            
            <div class="preset-preview mt-3 p-3 border rounded bg-light" style="display: none;">
                <h6 class="mb-2"><?php echo LANG_CORE_BASEPOSTBLOCK_PRESET_PREVIEW_TITLE; ?></h6>
                <div class="preset-preview-content small text-muted">
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function getSettingsFormWithPresets($currentSettings = []): string {
        $presetSelector = $this->getPresetSelector($currentSettings);
        $customSettingsForm = $this->getSettingsForm($currentSettings);

        return $presetSelector . $customSettingsForm;
    }

    public function getShortcodes(): array {
        return [
            '{block_id}' => LANG_CORE_BASEPOSTBLOCK_SHORTCODE_BLOCK_ID,
            '{block_type}' => LANG_CORE_BASEPOSTBLOCK_SHORTCODE_BLOCK_TYPE,
            '{block_name}' => LANG_CORE_BASEPOSTBLOCK_SHORTCODE_BLOCK_NAME,
            '{custom_class}' => LANG_CORE_BASEPOSTBLOCK_SHORTCODE_CUSTOM_CLASS,
            '{preset_id}' => LANG_CORE_BASEPOSTBLOCK_SHORTCODE_PRESET_ID,
            '{preset_name}' => LANG_CORE_BASEPOSTBLOCK_SHORTCODE_PRESET_NAME
        ];
    }

    public function getAdminCss(): array {
        return [];
    }

    public function getAdminJs(): array {
        return [];
    }

    public function getFrontendCss(): array {
        return [];
    }

    public function getFrontendJs(): array {
        return [];
    }

    public function getAdminInlineCss(): string {
        return '';
    }

    public function getAdminInlineJs(): string {
        return '';
    }

    public function getFrontendInlineCss(): string {
        return '';
    }

    public function getFrontendInlineJs(): string {
        return '';
    }

    public function loadAssets(bool $isAdmin = false): void {
        if ($isAdmin) {
            foreach ($this->getAdminCss() as $cssFile) {
                admin_css($cssFile);
            }
            foreach ($this->getAdminJs() as $jsFile) {
                admin_js($jsFile);
            }

            $inlineCss = $this->getAdminInlineCss();
            $inlineJs = $this->getAdminInlineJs();
        } else {
            foreach ($this->getFrontendCss() as $cssFile) {
                front_css($cssFile);
            }
            foreach ($this->getFrontendJs() as $jsFile) {
                front_js($jsFile);
            }

            $inlineCss = $this->getFrontendInlineCss();
            $inlineJs = $this->getFrontendInlineJs();
        }

        if (!empty($inlineCss)) {
            if ($isAdmin) {
                admin_inline_css($inlineCss);
            } else {
                front_inline_css($inlineCss);
            }
        }

        if (!empty($inlineJs)) {
            if ($isAdmin) {
                admin_inline_js($inlineJs);
            } else {
                front_inline_js($inlineJs);
            }
        }
    }

    protected function autoLoadFrontendAssets(): void {
        static $loadedBlocks = [];

        $blockName = $this->getSystemName();

        if (!isset($loadedBlocks[$blockName])) {
            $this->loadAssets(false);
            $loadedBlocks[$blockName] = true;
        }
    }

    public function validateSettings($settings): array {
        return [true, []];
    }

    public function prepareSettings($settings): array {
        if (!is_array($settings)) {
            $settings = [];
        }

        if (isset($_POST['settings']) && is_array($_POST['settings'])) {
            foreach ($_POST['settings'] as $key => $value) {
                $settings[$key] = is_string($value) ? trim($value) : $value;
            }
        }

        return $settings;
    }

    public function prepareContent($content): array {
        if (!is_array($content)) {
            $content = [];
        }

        if (isset($_POST['content']) && is_array($_POST['content'])) {
            foreach ($_POST['content'] as $key => $value) {
                $content[$key] = is_string($value) ? trim($value) : $value;
            }
        }

        return $content;
    }

    public function canUseInPosts(): bool {
        return true;
    }

    public function canUseInPages(): bool {
        return true;
    }

    public function getCategory(): string {
        return 'basic';
    }

    public function getDefaultContent(): array {
        return [];
    }

    public function getDefaultSettings(): array {
        return [];
    }

    public function extractFromHtml(string $html): ?array {
        $plainText = trim(strip_tags($html));
        if (!empty($plainText)) {
            return ['text' => $plainText];
        }
        return null;
    }

    public function canExtractFromHtml(): bool {
        return true;
    }

    public function validateAndNormalizeContent($content): array {
        if (is_string($content)) {
            $decoded = json_decode($content, true);
            return is_array($decoded) ? $decoded : ['text' => $content];
        }

        if (!is_array($content)) {
            return ['text' => (string)$content];
        }

        return $content;
    }

    public function validateAndNormalizeSettings($settings): array {
        if (is_string($settings)) {
            $decoded = json_decode($settings, true);
            return is_array($decoded) ? $decoded : [];
        }

        if (!is_array($settings)) {
            return [];
        }

        return $settings;
    }

    protected function safeRender($content, $settings = []): string {
        return $this->processFrontend($content, $settings);
    }

    protected function renderWithTemplate($content, $settings, $template): string {
        $content = $this->validateAndNormalizeContent($content);
        $settings = $this->validateAndNormalizeSettings($settings);

        $result = $template;

        foreach ($content as $key => $value) {
            $placeholder = '{' . $key . '}';
            if (strpos($result, $placeholder) !== false) {
                if (strip_tags($value) !== $value) {
                    $result = str_replace($placeholder, $value, $result);
                } else {
                    $result = str_replace($placeholder, html($value), $result);
                }
            }
        }

        foreach ($settings as $key => $value) {
            $placeholder = '{' . $key . '}';
            if (strpos($result, $placeholder) !== false) {
                $result = str_replace($placeholder, html($value), $result);
            }
        }

        return $result;
    }

    protected function containsHtml($string): bool {
        return $string !== strip_tags($string);
    }

    public function getPreviewHtml($content = [], $settings = []): string {
        $content = $this->validateAndNormalizeContent($content);
        $settings = $this->validateAndNormalizeSettings($settings);

        $hasContent = $this->hasPreviewContent($content);

        ob_start();
        ?>
        <div class="post-block-preview post-block-preview-<?= $this->getSystemName() ?>">
            <div class="preview-wrapper">
                <div class="preview-header">
                    <div class="preview-header-content">
                        <div class="preview-icon">
                            <?= bloggy_icon('bs', $this->getIcon(), '22', 'currentColor') ?>
                        </div>
                        <div class="preview-info">
                            <div class="preview-title">
                                <strong><?= $this->getName() ?></strong>
                                <?php if ($this->hasSettings($settings)) { ?>
                                    <span class="badge bg-info badge-sm"><?php echo LANG_CORE_BASEPOSTBLOCK_PREVIEW_CONFIGURED; ?></span>
                                <?php } ?>
                            </div>
                            <div class="preview-stats">
                                <?= $this->getPreviewStats($content, $settings) ?>
                            </div>
                        </div>
                    </div>
                    <div class="preview-actions">
                        <button type="button" class="btn btn-xs btn-outline-secondary preview-edit-btn" 
                                onclick="postBlocksManager.editBlock('{block_id}')">
                            <?php echo bloggy_icon('bs', 'pencil', null, 'currentColor'); ?>
                        </button>
                    </div>
                </div>
                
                <div class="preview-body">
                    <?php if ($hasContent) { ?>
                        <?= $this->renderPreviewContent($content, $settings) ?>
                    <?php } else { ?>
                        <div class="preview-empty-state">
                            <?= bloggy_icon('bs', $this->getEmptyIcon(), '36', 'currentColor') ?>
                            <div class="empty-text"><?= $this->getEmptyText() ?></div>
                            <button type="button" class="btn btn-sm btn-outline-primary mt-2" 
                                    onclick="postBlocksManager.editBlock('{block_id}')">
                                <?php echo bloggy_icon('bs', 'plus-circle', null, 'currentColor'); ?> <?php echo LANG_CORE_BASEPOSTBLOCK_PREVIEW_ADD_CONTENT; ?>
                            </button>
                        </div>
                    <?php } ?>
                </div>
                
                <?php if ($hasContent) { ?>
                    <div class="preview-footer">
                        <div class="preview-footer-content">
                            <?php if ($this->hasSettings($settings)) { ?>
                                <span class="badge bg-light text-dark">
                                    <?php echo bloggy_icon('bs', 'gear', null, 'currentColor'); ?> <?php echo LANG_CORE_BASEPOSTBLOCK_PREVIEW_CONFIGURED_LABEL; ?>
                                </span>
                            <?php } ?>
                            <?php if (!empty($settings['preset_name'])) { ?>
                                <span class="badge bg-info">
                                    <?php echo bloggy_icon('bs', 'stars', null, 'currentColor'); ?> <?= html($settings['preset_name']) ?>
                                </span>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    protected function hasPreviewContent($content): bool {
        if (empty($content)) {
            return false;
        }

        foreach ($content as $value) {
            if (is_string($value) && trim($value) !== '') {
                return true;
            }
            if (is_array($value) && !empty($value)) {
                return true;
            }
            if (!empty($value)) {
                return true;
            }
        }

        return false;
    }

    protected function hasSettings($settings): bool {
        if (empty($settings)) {
            return false;
        }

        $systemFields = ['preset_id', 'preset_name', 'custom_class'];
        foreach ($settings as $key => $value) {
            if (!in_array($key, $systemFields) && !empty($value)) {
                return true;
            }
        }

        return false;
    }

    protected function getPreviewStats($content, $settings): string {
        $stats = [];

        if (isset($content['text']) && is_string($content['text'])) {
            $stats[] = sprintf(LANG_CORE_BASEPOSTBLOCK_STATS_CHARS, strlen($content['text']));
        }

        if (isset($content['images']) && is_array($content['images'])) {
            $stats[] = sprintf(LANG_CORE_BASEPOSTBLOCK_STATS_IMAGES, count($content['images']));
        }

        if (isset($content['items']) && is_array($content['items'])) {
            $stats[] = sprintf(LANG_CORE_BASEPOSTBLOCK_STATS_ITEMS, count($content['items']));
        }

        return implode(' · ', $stats);
    }

    protected function renderPreviewContent($content, $settings): string {
        if (isset($content['text'])) {
            $text = $content['text'];
            $preview = strip_tags($text);
            $preview = mb_substr($preview, 0, 150);

            return '<div class="text-preview">' . nl2br(html($preview)) .
                   (strlen(strip_tags($text)) > 150 ? '...' : '') . '</div>';
        }

        return '<pre class="small text-muted">' .
               html(json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) .
               '</pre>';
    }

    protected function getEmptyIcon(): string {
        return $this->getIcon();
    }

    protected function getEmptyText(): string {
        return LANG_CORE_BASEPOSTBLOCK_EMPTY_TEXT;
    }

    protected function normalizeContentData($content): array {
        if (empty($content)) {
            return [];
        }

        if (is_string($content)) {
            return ['text' => $content];
        }

        if (is_array($content)) {
            $normalized = [];

            if (isset($content['content']) && !isset($content['text'])) {
                $normalized['text'] = $content['content'];
            }

            if (isset($content['image_url']) && !isset($content['url'])) {
                $normalized['url'] = $content['image_url'];
            }

            if (isset($content['alt_text']) && !isset($content['alt'])) {
                $normalized['alt'] = $content['alt_text'];
            }

            return array_merge($content, $normalized);
        }

        return [];
    }

    protected function preparePreviewContent($content, $maxLength = 150): string {
        if (is_string($content)) {
            $text = strip_tags($content);
            if (mb_strlen($text) > $maxLength) {
                return mb_substr($text, 0, $maxLength) . '...';
            }
            return $text;
        }

        if (is_array($content)) {
            foreach ($content as $value) {
                if (is_string($value) && trim($value) !== '') {
                    return $this->preparePreviewContent($value, $maxLength);
                }
            }
        }

        return '';
    }

    public function getSimplePreview($content = [], $settings = []): string {
        $content = $this->validateAndNormalizeContent($content);
        $settings = $this->validateAndNormalizeSettings($settings);

        ob_start();
        ?>
        <div class="post-block-preview-default">
            <div class="preview-header">
                <?= bloggy_icon('bs', $this->getIcon(), '22', 'currentColor') ?>
                <strong><?= $this->getName() ?></strong>
            </div>
            <?php if (!empty($content)): ?>
                <div class="preview-content">
                    <?php foreach ($content as $key => $value) { ?>
                        <?php if (is_string($value) && !empty(trim($value))) { ?>
                            <div class="preview-item">
                                <small class="text-muted"><?= html($key) ?>:</small>
                                <div class="text-truncate"><?= html(substr($value, 0, 100)) ?></div>
                            </div>
                        <?php } ?>
                    <?php } ?>
                </div>
            <?php else: ?>
                <div class="text-muted small"><?php echo LANG_CORE_BASEPOSTBLOCK_SIMPLE_PREVIEW_NO_DATA; ?></div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public function canShowPreview(): bool {
        return true;
    }

    public function getPreviewCss(): array {
        return [];
    }

    public function getPreviewJs(): array {
        return [];
    }

    public function loadPreviewAssets(): void {
        static $loaded = false;

        if (!$loaded) {
            foreach ($this->getPreviewCss() as $cssFile) {
                admin_css($cssFile);
            }
            foreach ($this->getPreviewJs() as $jsFile) {
                admin_js($jsFile);
            }
            $loaded = true;
        }
    }
}