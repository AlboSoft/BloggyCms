<?php

abstract class BaseHtmlBlock {

    protected $sourceTemplate = null;

    public function setSourceTemplate(?string $template): void {
        $this->sourceTemplate = $template;
    }

    abstract public function getName(): string;

    abstract public function getSystemName(): string;

    abstract public function getDescription(): string;

    public function getIcon(): string {
        return 'box';
    }

    public function getAuthor(): string {
        return 'BloggyCMS Team';
    }

    public function getVersion(): string {
        return '1.0.0';
    }

    public function getAuthorWebsite(): string {
        return '';
    }

    public function getShortDescription(): string {
        return $this->getDescription();
    }

    abstract public function getSettingsForm($currentSettings = []): string;

    public function processFrontend($settings = [], $templateName = null): string {
        $template = $templateName ?? ($settings['template'] ?? 'default');

        return bloggy_icons_html($this->renderFromTemplate($settings, $template));
    }

    protected function renderFromTemplate($settings = [], $templateName = 'default'): string {
        $templatePath = $this->findTemplatePath($templateName);

        if ($templatePath && file_exists($templatePath)) {
            extract([
                'settings' => $settings,
                'block' => $this,
                'templateName' => $templateName
            ], EXTR_SKIP);

            ob_start();
            include $templatePath;
            return ob_get_clean();
        }

        if ($templateName !== 'default') {
            return $this->renderFromTemplate($settings, 'default');
        }

        return $this->getFallbackContent($settings);
    }

    protected function findTemplatePath($templateName = 'default'): ?string {
        $systemName = $this->getSystemName();
        $preferredTemplate = $this->getTemplate();
        $templateCandidates = [];

        if ($preferredTemplate && strcasecmp($preferredTemplate, 'all') !== 0) {
            $templateCandidates[] = $preferredTemplate;
        }
        $templateCandidates[] = get_current_template();
        if (!empty($this->sourceTemplate)) {
            $templateCandidates[] = $this->sourceTemplate;
        }
        $templateCandidates[] = 'default';
        $templateCandidates = array_values(array_unique($templateCandidates));

        foreach ($templateCandidates as $templateDirectory) {
            $path = BASE_PATH . "/templates/{$templateDirectory}/front/assets/html_blocks/{$systemName}/{$templateName}.php";
            if (is_file($path)) {
                return $path;
            }
        }

        foreach ($templateCandidates as $templateDirectory) {
            $legacyPath = BASE_PATH . "/templates/{$templateDirectory}/front/html_blocks/{$systemName}.php";
            if (is_file($legacyPath)) {
                return $legacyPath;
            }
        }

        return null;
    }

    protected function getFallbackContent($settings): string {
        return sprintf(LANG_CORE_BASEHTMLBLOCK_TEMPLATE_NOT_FOUND, $this->getName());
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

    public function getFrontendInlineCss(): string {
        return '';
    }

    public function getFrontendInlineJs(): string {
        return '';
    }

    public function validateSettings($settings): array {
        return [true, []];
    }

    public function prepareSettings($settings): array {
        return $settings;
    }

    public function getTemplate(): string {
        return 'all';
    }

    public function getSystemCss(): array {
        return [];
    }

    public function getSystemJs(): array {
        return [];
    }

    public function getSystemInlineCss(): string {
        return '';
    }

    public function getSystemInlineJs(): string {
        return '';
    }

    public function getAvailableTemplates(): array {
        $templates = [];
        $systemName = $this->getSystemName();
        $templatesDir = BASE_PATH . '/templates';
        $templateDirs = array_values(array_unique(array_filter([
            get_current_template(),
            $this->sourceTemplate,
            'default'
        ])));

        foreach ($templateDirs as $templateDir) {
            $blockDir = $templatesDir . '/' . $templateDir . '/front/assets/html_blocks/' . $systemName;
            if (is_dir($blockDir)) {
                foreach (glob($blockDir . '/*.php') ?: [] as $file) {
                    $templateName = pathinfo($file, PATHINFO_FILENAME);
                    $templates[$templateName] = $this->getTemplateDescription($templateName, $file);
                }
            }

            $legacyFile = $templatesDir . '/' . $templateDir . '/front/html_blocks/' . $systemName . '.php';
            if (is_file($legacyFile)) {
                $description = $this->getTemplateDescription('default', $legacyFile);
                $templates['default'] = $description . ' [' . $templateDir . '] (legacy)';
            }
        }

        if (empty($templates)) {
            $templates['default'] = LANG_CORE_BASEHTMLBLOCK_DEFAULT_TEMPLATE;
        }

        return $templates;
    }

    protected function getTemplateDescription($templateName, $filePath): string {
        if (!file_exists($filePath)) {
            return $templateName;
        }

        $content = file_get_contents($filePath);
        if (preg_match('/\/\*\*\s*(.*?)\s*\*\//s', $content, $matches)) {
            $lines = explode("\n", $matches[1]);
            foreach ($lines as $line) {
                $line = trim($line, " *\t\r\n\0\x0B");
                if (strpos($line, '@') === false && !empty($line)) {
                    return $line;
                }
            }
        }

        return $templateName;
    }

    protected function getTemplatesDirectory(): string {
        return '';
    }

    protected function getTemplatePath($templateName = 'default'): string {
        $path = $this->findTemplatePath($templateName);
        return $path ?: '';
    }
}