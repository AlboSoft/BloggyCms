<?php

class TextHelper {

    public static function truncate($text, $length = 100, $append = '...') {
        $text = strip_tags($text);

        if (mb_strlen($text) <= $length) {
            return $text;
        }

        $text = mb_substr($text, 0, $length);
        $text = mb_substr($text, 0, mb_strrpos($text, ' '));

        return $text . $append;
    }

    public static function highlightSearchTerms($text, $query, $highlightClass = 'search-highlight') {
        if (empty($query) || empty($text)) {
            return $text;
        }

        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        $query = preg_quote($query, '/');

        $words = explode(' ', $query);

        foreach ($words as $word) {
            if (strlen($word) > 2) {
                $pattern = '/(' . $word . ')/iu';
                $replacement = '<span class="' . $highlightClass . '">$1</span>';
                $text = preg_replace($pattern, $replacement, $text);
            }
        }

        return $text;
    }

    public static function stripHtmlAndTruncate($html, $length = 100, $append = '...') {
        $text = strip_tags($html);
        return self::truncate($text, $length, $append);
    }
}

function truncate_text($text, $length = 100, $append = '...') {
    return TextHelper::truncate($text, $length, $append);
}

function highlight_search_terms($text, $query, $highlightClass = 'search-highlight') {
    return TextHelper::highlightSearchTerms($text, $query, $highlightClass);
}

function strip_html_and_truncate($html, $length = 100, $append = '...') {
    return TextHelper::stripHtmlAndTruncate($html, $length, $append);
}

function bloggy_icon($set, $icon, $size = null, $color = null, $class = null) {
    $attrs = [];

    $icon = trim((string)$icon);
    if ($icon === '') {
        return '';
    }

    $icon = preg_replace('/^bi\s+/', '', $icon);
    $icon = preg_replace('/^bi-/', '', $icon);
    $icon = trim($icon);
    if ($icon === '') {
        return '';
    }

    $baseClass = 'icon icon-' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8');
    $attrs['class'] = $class ? $baseClass . ' ' . $class : $baseClass;

    if ($size === null || $size === '') {
        $size = '1em';
    }

    list($width, $height) = explode(' ', $size . ' ' . $size);
    $attrs['width'] = $width;
    $attrs['height'] = $height ?: $width;

    if ($color) {
        $attrs['style'] = 'fill: ' . $color;
    } else {
        $attrs['style'] = 'fill: #2d5f94;';
    }

    $attrsString = '';
    foreach ($attrs as $name => $value) {
        $attrsString .= ' ' . $name . '="' . htmlspecialchars($value) . '"';
    }

    return sprintf(
        '<svg%s><use href="%s#%s"/></svg>',
        $attrsString,
        BASE_URL . '/templates/default/admin/icons/' . $set . '.svg',
        htmlspecialchars($icon)
    );
}

function bloggy_icons_html($html) {
    if (!is_string($html) || $html === '' || strpos($html, 'bi bi-') === false) {
        return $html;
    }

    return preg_replace_callback(
        '/<i\s+class="bi bi-([a-z0-9-]+)((?:\s[^"]*)?)"\s*>\s*<\/i>/',
        function ($matches) {
            $extra = trim($matches[2]);
            return bloggy_icon('bs', $matches[1], '1em', 'currentColor', $extra);
        },
        $html
    );
}

function html($string) {
    if ($string === null) {
        return '';
    }

    if (!is_string($string) && !is_numeric($string)) {
        if (is_object($string) && method_exists($string, '__toString')) {
            $string = (string)$string;
        } else {
            return '';
        }
    }

    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

function plural_form(int $number, array $forms): string {
    $cases = [2, 0, 1, 1, 1, 2];
    $index = ($number % 100 > 4 && $number % 100 < 20) ? 2 : $cases[min($number % 10, 5)];
    return $forms[$index];
}

function get_numeric_ending($number, $endings) {
    $number = $number % 100;
    if ($number >= 11 && $number <= 19) {
        return $endings[2];
    }
    $i = $number % 10;
    switch ($i) {
        case 1: return $endings[0];
        case 2:
        case 3:
        case 4: return $endings[1];
        default: return $endings[2];
    }
}