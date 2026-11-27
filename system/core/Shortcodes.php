<?php

/**
* Единый реестр шорткодов ядра (совместим с ShortcodeRegistry)
*/
class Shortcodes {
    private static $shortcodes = [];

    public static function add(string $name, callable $callback): void {
        self::$shortcodes[strtolower($name)] = $callback;
    }

    public static function remove(string $name): void {
        unset(self::$shortcodes[strtolower($name)]);
    }

    public static function has(string $name): bool {
        return isset(self::$shortcodes[strtolower($name)]);
    }

    public static function getAll(): array {
        return self::$shortcodes;
    }

    public static function process(string $content): string {
        if (empty(self::$shortcodes) || strpos($content, '{') === false) {
            return $content;
        }

        $content = preg_replace_callback(
            '/\{([a-z0-9_-]+(?::[a-z0-9_-]+)?)(?:\s+([^}]+))?\}(.*?)\{\/\1\}/is',
            function($matches) {
                $name = strtolower($matches[1]);
                $attrs = self::parseAttributes($matches[2] ?? '');
                $innerContent = $matches[3];

                if (isset(self::$shortcodes[$name])) {
                    try {
                        $result = call_user_func(self::$shortcodes[$name], $attrs, $innerContent);
                        return $result !== null ? $result : $matches[0];
                    } catch (Throwable $e) {
                        return $matches[0];
                    }
                }

                return $matches[0];
            },
            $content
        );

        $content = preg_replace_callback(
            '/\{([a-z0-9_-]+(?::[a-z0-9_-]+)?)(?:\s+([^}]+))?\}/i',
            function($matches) {
                $name = strtolower($matches[1]);
                $attrs = self::parseAttributes($matches[2] ?? '');

                if (isset(self::$shortcodes[$name])) {
                    try {
                        $result = call_user_func(self::$shortcodes[$name], $attrs);
                        return $result !== null ? $result : $matches[0];
                    } catch (Throwable $e) {
                        return $matches[0];
                    }
                }

                return $matches[0];
            },
            $content
        );

        return $content;
    }

    private static function parseAttributes(string $attrString): array {
        $attrs = [];
        if ($attrString !== '') {
            preg_match_all('/(\w+)\s*=\s*(["\'])(.*?)\2/', $attrString, $attrMatches, PREG_SET_ORDER);
            foreach ($attrMatches as $attr) {
                $attrs[$attr[1]] = $attr[3];
            }
        }
        return $attrs;
    }
}