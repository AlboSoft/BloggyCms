<?php

\Event::listen('controller.render.before', function($data) {
    $isDisabled = \SettingsHelper::get('controller_posts', 'disable', false);
    
    if (!$isDisabled) {
        return;
    }
    
    $templateName = $data['template'] ?? '';
    $isAdmin = strpos($templateName, 'admin/') === 0;
    
    if (!$isAdmin && $templateName !== '' &&
        (strpos($templateName, 'posts/') === 0 || 
         strpos($templateName, 'front/posts/') === 0)) {
        
        http_response_code(404);
        $currentTpl = function_exists('get_current_template') ? get_current_template() : DEFAULT_TEMPLATE;
        $candidates = [
            TEMPLATES_PATH . '/' . $currentTpl . '/404.php',
            TEMPLATES_PATH . '/' . DEFAULT_TEMPLATE . '/404.php',
            TEMPLATES_PATH . '/default/404.php',
        ];
        foreach ($candidates as $templateFile) {
            if (file_exists($templateFile)) {
                include $templateFile;
                exit;
            }
        }
        echo "404 - Posts module is disabled";
        exit;
    }
}, 100);