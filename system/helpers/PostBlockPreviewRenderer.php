<?php

class PostBlockPreviewRenderer {

    private $postBlockManager;

    public function __construct(PostBlockManager $postBlockManager) {
        $this->postBlockManager = $postBlockManager;
    }

    public function renderPreview($blockType, $content = [], $settings = []): string {
        $blockInstance = $this->postBlockManager->getBlockInstance($blockType);

        if (!$blockInstance) {
            return $this->renderDefaultPreview($blockType, $content);
        }

        $blockInstance->loadPreviewAssets();

        if (!$blockInstance->canShowPreview()) {
            return $blockInstance->getSimplePreview($content, $settings);
        }

        try {
            return $blockInstance->getPreviewHtml($content, $settings);
        } catch (Exception $e) {
            return $this->renderErrorPreview($blockType, $e->getMessage());
        }
    }

    public function getPreviewViaAjax($blockType, $content = [], $settings = []): array {
        try {
            $html = $this->renderPreview($blockType, $content, $settings);

            return [
                'success' => true,
                'html' => $html,
                'block_type' => $blockType
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'html' => $this->renderErrorPreview($blockType, $e->getMessage())
            ];
        }
    }

    private function renderDefaultPreview($blockType, $content): string {
        ob_start();
        ?>
        <div class="post-block-preview post-block-preview-default">
            <div class="preview-header bg-light p-2 border-bottom">
                <div class="d-flex align-items-center">
                    <?php echo bloggy_icon('bs', 'box', null, 'currentColor', 'me-2'); ?>
                    <strong><?= htmlspecialchars($blockType) ?></strong>
                </div>
            </div>
            <div class="preview-body p-3">
                <?php if (!empty($content)) { ?>
                    <div class="small text-muted">
                        <pre class="mb-0" style="font-size: 11px;"><?= htmlspecialchars(json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                    </div>
                <?php } else { ?>
                    <div class="text-center text-muted py-2">
                        <?php echo bloggy_icon('bs', 'inbox', null, 'currentColor'); ?>
                        <div class="small"><?php echo LANG_HELPER_POSTBLOCKPREVIEW_NO_DATA; ?></div>
                    </div>
                <?php } ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function renderErrorPreview($blockType, $error): string {
        ob_start();
        ?>
        <div class="post-block-preview post-block-preview-error border border-danger">
            <div class="preview-header bg-danger text-white p-2">
                <div class="d-flex align-items-center">
                    <?php echo bloggy_icon('bs', 'exclamation-triangle', null, 'currentColor', 'me-2'); ?>
                    <strong><?php echo sprintf(LANG_HELPER_POSTBLOCKPREVIEW_ERROR_HEADER, htmlspecialchars($blockType)); ?></strong>
                </div>
            </div>
            <div class="preview-body p-3">
                <div class="alert alert-danger small mb-0">
                    <?= htmlspecialchars($error) ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}