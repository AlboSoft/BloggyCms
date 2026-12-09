<?php

if (!function_exists('front_css')) {
    function front_css(string $path): void {
        AssetManager::getInstance()->addCss($path, 'frontend');
    }
}

if (!function_exists('front_js')) {
    function front_js(string $path): void {
        AssetManager::getInstance()->addJs($path, 'frontend');
    }
}

if (!function_exists('front_inline_css')) {
    function front_inline_css(string $css): void {
        AssetManager::getInstance()->addInlineCss($css, 'frontend');
    }
}

if (!function_exists('front_inline_js')) {
    function front_inline_js(string $js): void {
        AssetManager::getInstance()->addInlineJs($js, 'frontend');
    }
}

if (!function_exists('front_bottom_js')) {
    function front_bottom_js(string $js): void {
        AssetManager::getInstance()->addBottomJs($js, 'frontend');
    }
}

if (!function_exists('render_front_bottom_js')) {
    function render_front_bottom_js(): string {
        return AssetManager::getInstance()->renderBottomJs('frontend');
    }
}

if (!function_exists('render_front_assets')) {
    function render_front_assets(): string {
        return AssetManager::getInstance()->renderCss('frontend') .
               AssetManager::getInstance()->renderJs('frontend');
    }
}

if (!function_exists('render_front_css')) {
    function render_front_css(bool $clear = false): string {
        return AssetManager::getInstance()->renderCss('frontend', $clear);
    }
}

if (!function_exists('render_front_js')) {
    function render_front_js(): string {
        return AssetManager::getInstance()->renderJs('frontend');
    }
}

if (!function_exists('admin_css')) {
    function admin_css(string $path): void {
        AssetManager::getInstance()->addCss($path, 'admin');
    }
}

if (!function_exists('admin_js')) {
    function admin_js(string $path): void {
        AssetManager::getInstance()->addJs($path, 'admin');
    }
}

if (!function_exists('admin_inline_css')) {
    function admin_inline_css(string $css): void {
        AssetManager::getInstance()->addInlineCss($css, 'admin');
    }
}

if (!function_exists('admin_inline_js')) {
    function admin_inline_js(string $js): void {
        AssetManager::getInstance()->addInlineJs($js, 'admin');
    }
}

if (!function_exists('admin_bottom_js')) {
    function admin_bottom_js(string $js): void {
        AssetManager::getInstance()->addBottomJs($js, 'admin');
    }
}

if (!function_exists('render_admin_bottom_js')) {
    function render_admin_bottom_js(): string {
        return AssetManager::getInstance()->renderBottomJs('admin');
    }
}

if (!function_exists('render_admin_assets')) {
    function render_admin_assets(): string {
        return AssetManager::getInstance()->renderCss('admin') .
               AssetManager::getInstance()->renderJs('admin');
    }
}

if (!function_exists('render_admin_css')) {
    function render_admin_css(): string {
        return AssetManager::getInstance()->renderCss('admin');
    }
}

if (!function_exists('render_admin_js')) {
    function render_admin_js(): string {
        return AssetManager::getInstance()->renderJs('admin');
    }
}

if (!function_exists('asset_css')) {
    function asset_css(string $path): void {
        AssetManager::getInstance()->addCss($path);
    }
}

if (!function_exists('asset_js')) {
    function asset_js(string $path): void {
        AssetManager::getInstance()->addJs($path);
    }
}

if (!function_exists('asset_inline_css')) {
    function asset_inline_css(string $css): void {
        AssetManager::getInstance()->addInlineCss($css);
    }
}

if (!function_exists('asset_inline_js')) {
    function asset_inline_js(string $js): void {
        AssetManager::getInstance()->addInlineJs($js);
    }
}

if (!function_exists('render_assets')) {
    function render_assets(): string {
        return AssetManager::getInstance()->renderAll();
    }
}

if (!function_exists('asset_bottom_js')) {
    function asset_bottom_js(string $js): void {
        AssetManager::getInstance()->addBottomJs($js);
    }
}

if (!function_exists('render_bottom_js')) {
    function render_bottom_js(): string {
        return AssetManager::getInstance()->renderBottomJs();
    }
}

if (!function_exists('add_bottom_js')) {
    function add_bottom_js(string $js): void {
        if (defined('ADMIN_URL') && strpos($_SERVER['REQUEST_URI'], ADMIN_URL) === 0) {
            admin_bottom_js($js);
        } else {
            front_bottom_js($js);
        }
    }
}

if (!function_exists('base_admin_css')) {
    function base_admin_css(array $files): void {
        foreach ($files as $file) {
            AssetManager::getInstance()->addBaseCss(
                'templates/default/admin/assets/css/' . $file . '.css',
                'admin'
            );
        }
    }
}

if (!function_exists('base_admin_js')) {
    function base_admin_js(array $files): void {
        foreach ($files as $file) {
            AssetManager::getInstance()->addBaseJs(
                'templates/default/admin/assets/js/' . $file . '.js',
                'admin'
            );
        }
    }
}

if (!function_exists('base_front_css')) {
    function base_front_css(array $files): void {
        $template = SettingsHelper::getCurrentTemplate();
        foreach ($files as $file) {
            AssetManager::getInstance()->addBaseCss(
                'templates/' . $template . '/front/assets/css/' . $file . '.css',
                'frontend'
            );
        }
    }
}

if (!function_exists('base_front_js')) {
    function base_front_js(array $files): void {
        $template = SettingsHelper::getCurrentTemplate();
        foreach ($files as $file) {
            AssetManager::getInstance()->addBaseJs(
                'templates/' . $template . '/front/assets/js/' . $file . '.js',
                'frontend'
            );
        }
    }
}

if (!function_exists('add_html_block_css')) {
    function add_html_block_css(string $path): void {
        front_css($path);
    }
}

if (!function_exists('add_html_block_js')) {
    function add_html_block_js(string $path): void {
        front_js($path);
    }
}

if (!function_exists('add_inline_css')) {
    function add_inline_css(string $css): void {
        if (defined('ADMIN_URL') && strpos($_SERVER['REQUEST_URI'], ADMIN_URL) === 0) {
            admin_inline_css($css);
        } else {
            front_inline_css($css);
        }
    }
}

if (!function_exists('add_inline_js')) {
    function add_inline_js(string $js): void {
        if (defined('ADMIN_URL') && strpos($_SERVER['REQUEST_URI'], ADMIN_URL) === 0) {
            admin_inline_js($js);
        } else {
            front_inline_js($js);
        }
    }
}

if (!function_exists('add_admin_css')) {
    function add_admin_css(string $path): void {
        admin_css($path);
    }
}

if (!function_exists('add_admin_js')) {
    function add_admin_js(string $path): void {
        admin_js($path);
    }
}

if (!function_exists('add_frontend_css')) {
    function add_frontend_css(string $path): void {
        front_css($path);
    }
}

if (!function_exists('add_frontend_js')) {
    function add_frontend_js(string $path): void {
        front_js($path);
    }
}

if (!function_exists('js')) {
    function js(string $js, bool $bottom = false, ?string $context = null): void {
        if ($bottom) {
            if ($context === 'admin') {
                admin_bottom_js($js);
            } elseif ($context === 'frontend') {
                front_bottom_js($js);
            } else {
                asset_bottom_js($js);
            }
        } else {
            if ($context === 'admin') {
                admin_inline_js($js);
            } elseif ($context === 'frontend') {
                front_inline_js($js);
            } else {
                asset_inline_js($js);
            }
        }
    }
}

if (!function_exists('js_var')) {
    function js_var(string $name, $value, bool $bottom = false, ?string $context = null): void {
        $js = sprintf('window.%s = %s;', $name, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        js($js, $bottom, $context);
    }
}

if (!function_exists('js_config')) {
    function js_config(array $config, bool $bottom = false, ?string $context = null): void {
        foreach ($config as $name => $value) {
            js_var($name, $value, $bottom, $context);
        }
    }
}