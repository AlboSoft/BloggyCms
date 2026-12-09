
(function (global) {
    'use strict';

    function baseUrl() {
        if (typeof global.BASE_URL === 'string') {
            return global.BASE_URL;
        }
        var meta = document.querySelector('meta[name="base-url"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function normalizeName(name) {
        return String(name == null ? '' : name)
            .replace(/^bi\s+/, '')
            .replace(/^bi-/, '')
            .trim();
    }

    function bloggyIcon(name, size, color, className) {
        var icon = normalizeName(name);
        if (!icon) {
            return '';
        }

        var iconSize = size == null || size === '' ? '1em' : String(size);
        var parts = iconSize.split(' ');
        var width = parts[0] || '1em';
        var height = parts[1] || width;
        var fill = color || 'currentColor';

        var classes = 'icon icon-' + icon;
        if (className) {
            classes += ' ' + className;
        }

        return '<svg class="' + classes + '" width="' + width + '" height="' + height +
            '" style="fill: ' + fill + '"><use href="' + baseUrl() +
            '/templates/default/admin/icons/bs.svg#' + icon + '"/></svg>';
    }

    global.bloggyIcon = bloggyIcon;
    global.bloggy_icon = bloggyIcon;
})(window);
