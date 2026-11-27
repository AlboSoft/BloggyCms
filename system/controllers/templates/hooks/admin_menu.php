<?php
Event::listen('admin.menu.items', function($items) {
    if (!is_array($items)) {
        return $items;
    }
    $label = defined('LANG_ADMIN_TEMPLATES_EDITOR')
        ? LANG_ADMIN_TEMPLATES_EDITOR
        : ((defined('ADMIN_LANGUAGE') && strpos(ADMIN_LANGUAGE, 'en') === 0) ? 'Templates' : 'Шаблоны');
    $items[] = [
        'section' => 'templates',
        'url' => ADMIN_URL . '/templates',
        'icon' => 'code-slash',
        'title' => $label,
        'priority' => 95,
    ];
    return $items;
});