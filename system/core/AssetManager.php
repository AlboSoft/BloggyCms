<?php

class AssetManager {

    private static $instance;

    private $resources = [
        'frontend' => [
            'css' => [],
            'js' => [],
            'inline_css' => [],
            'inline_js' => [],
            'bottom_js' => []
        ],
        'admin' => [
            'css' => [],
            'js' => [],
            'inline_css' => [],
            'inline_js' => [],
            'bottom_js' => []
        ]
    ];

    private $baseResources = [
        'frontend' => [
            'css' => [],
            'js' => []
        ],
        'admin' => [
            'css' => [],
            'js' => []
        ]
    ];

    private $registry = [
        'frontend_css' => [],
        'frontend_js' => [],
        'admin_css' => [],
        'admin_js' => []
    ];

    public static function getInstance(): self {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    private function normalizePath(string $path): string {
        if (defined('BASE_URL') && strpos($path, BASE_URL) === 0) {
            $path = substr($path, strlen(BASE_URL));
        }

        $path = trim($path, '/');
        $path = preg_replace('#/+#', '/', $path);

        return $path;
    }

    private function makeAbsoluteUrl(string $path): string {
        if (preg_match('#^(https?:|//)#', $path)) {
            return $path;
        }

        if (strpos($path, '/') === 0) {
            return $path;
        }

        return BASE_URL . '/' . ltrim($path, '/');
    }

    private function getContext(): string {
        $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (defined('ADMIN_URL')) {
            $adminPath = rtrim((string)(parse_url(ADMIN_URL, PHP_URL_PATH) ?? '/admin'), '/');
            if ($adminPath !== '' && ($reqPath === $adminPath || strpos($reqPath, $adminPath . '/') === 0)) {
                return 'admin';
            }
        }
        return 'frontend';
    }

    public function addCss(string $path, ?string $context = null): void {
        $context = $context ?: $this->getContext();
        $normalized = $this->normalizePath($path);

        if (!in_array($normalized, $this->registry["{$context}_css"])) {
            $this->resources[$context]['css'][] = $path;
            $this->registry["{$context}_css"][] = $normalized;
        }
    }

    public function addJs(string $path, ?string $context = null): void {
        $context = $context ?: $this->getContext();
        $normalized = $this->normalizePath($path);

        if (!in_array($normalized, $this->registry["{$context}_js"])) {
            $this->resources[$context]['js'][] = $path;
            $this->registry["{$context}_js"][] = $normalized;
        }
    }

    public function addInlineCss(string $css, ?string $context = null): void {
        $context = $context ?: $this->getContext();
        $this->resources[$context]['inline_css'][] = $css;
    }

    public function addInlineJs(string $js, ?string $context = null): void {
        $context = $context ?: $this->getContext();
        $this->resources[$context]['inline_js'][] = $js;
    }

    public function addBaseCss(string $path, ?string $context = null): void {
        $context = $context ?: $this->getContext();
        $normalized = $this->normalizePath($path);

        if (!in_array($normalized, $this->registry["{$context}_css"])) {
            $this->baseResources[$context]['css'][] = $path;
            $this->registry["{$context}_css"][] = $normalized;
        }
    }

    public function addBaseJs(string $path, ?string $context = null): void {
        $context = $context ?: $this->getContext();
        $normalized = $this->normalizePath($path);

        if (!in_array($normalized, $this->registry["{$context}_js"])) {
            $this->baseResources[$context]['js'][] = $path;
            $this->registry["{$context}_js"][] = $normalized;
        }
    }

    public function addBottomJs(string $js, ?string $context = null): void {
        $context = $context ?: $this->getContext();
        $this->resources[$context]['bottom_js'][] = $js;
    }

    public function renderCss(?string $context = null): string {
        $context = $context ?: $this->getContext();
        $html = '';

        foreach ($this->baseResources[$context]['css'] as $cssFile) {
            $html .= '<link rel="stylesheet" href="' .
                    html($this->makeAbsoluteUrl($cssFile)) . '">' . "\n";
        }

        foreach ($this->resources[$context]['css'] as $cssFile) {
            $html .= '<link rel="stylesheet" href="' .
                    html($this->makeAbsoluteUrl($cssFile)) . '">' . "\n";
        }

        if (!empty($this->resources[$context]['inline_css'])) {
            $html .= '<style>' . "\n";
            foreach ($this->resources[$context]['inline_css'] as $css) {
                $html .= $css . "\n";
            }
            $html .= '</style>' . "\n";
        }

        $this->baseResources[$context]['css'] = [];
        $this->resources[$context]['css'] = [];
        $this->resources[$context]['inline_css'] = [];
        $this->registry["{$context}_css"] = [];

        return $html;
    }

    public function renderJs(?string $context = null): string {
        $context = $context ?: $this->getContext();
        $html = '';

        foreach ($this->baseResources[$context]['js'] as $jsFile) {
            $html .= '<script src="' .
                    html($this->makeAbsoluteUrl($jsFile)) . '"></script>' . "\n";
        }

        foreach ($this->resources[$context]['js'] as $jsFile) {
            $html .= '<script src="' .
                    html($this->makeAbsoluteUrl($jsFile)) . '"></script>' . "\n";
        }

        if (!empty($this->resources[$context]['inline_js'])) {
            $html .= '<script>' . "\n";
            foreach ($this->resources[$context]['inline_js'] as $js) {
                $html .= $js . "\n";
            }
            $html .= '</script>' . "\n";
        }

        $this->baseResources[$context]['js'] = [];
        $this->resources[$context]['js'] = [];
        $this->resources[$context]['inline_js'] = [];
        $this->registry["{$context}_js"] = [];

        return $html;
    }

    public function renderBottomJs(?string $context = null): string {
        $context = $context ?: $this->getContext();

        if (empty($this->resources[$context]['bottom_js'])) {
            return '';
        }

        $html = '';
        foreach ($this->resources[$context]['bottom_js'] as $js) {
            $js = trim($js);

            if (preg_match('/^\s*<script[^>]*>/i', $js)) {
                $html .= $js . "\n";
            }
            elseif (preg_match('/<\/script>\s*$/i', $js)) {
                $html .= $js . "\n";
            }
            else {
                $html .= '<script>' . "\n" . $js . "\n" . '</script>' . "\n";
            }
        }

        $this->resources[$context]['bottom_js'] = [];

        return $html;
    }

    public function renderAll(?string $context = null): string {
        $context = $context ?: $this->getContext();
        return $this->renderCss($context) . $this->renderJs($context);
    }

    public function renderAllWithBottom(?string $context = null): string {
        $context = $context ?: $this->getContext();
        return $this->renderCss($context) . $this->renderJs($context) . $this->renderBottomJs($context);
    }

    public function clear(?string $context = null): void {
        if ($context) {
            $this->resources[$context] = [
                'css' => [], 'js' => [],
                'inline_css' => [], 'inline_js' => [], 'bottom_js' => []
            ];
            $this->baseResources[$context] = [
                'css' => [], 'js' => []
            ];
            $this->registry["{$context}_css"] = [];
            $this->registry["{$context}_js"] = [];
        } else {
            $this->resources = [
                'frontend' => ['css' => [], 'js' => [], 'inline_css' => [], 'inline_js' => [], 'bottom_js' => []],
                'admin' => ['css' => [], 'js' => [], 'inline_css' => [], 'inline_js' => [], 'bottom_js' => []]
            ];
            $this->baseResources = [
                'frontend' => ['css' => [], 'js' => []],
                'admin' => ['css' => [], 'js' => []]
            ];
            $this->registry = [
                'frontend_css' => [], 'frontend_js' => [],
                'admin_css' => [], 'admin_js' => []
            ];
        }
    }

    public function getStats(): array {
        return [
            'frontend' => [
                'css' => count($this->resources['frontend']['css']),
                'js' => count($this->resources['frontend']['js']),
                'base_css' => count($this->baseResources['frontend']['css']),
                'base_js' => count($this->baseResources['frontend']['js'])
            ],
            'admin' => [
                'css' => count($this->resources['admin']['css']),
                'js' => count($this->resources['admin']['js']),
                'base_css' => count($this->baseResources['admin']['css']),
                'base_js' => count($this->baseResources['admin']['js'])
            ]
        ];
    }
}