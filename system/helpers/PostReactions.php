<?php

class PostReactionsHelper {

    private static $setCache = null;

    private static $settingsCache = null;

    const SETTINGS_GROUP = 'controller_posts';

    public static function settings() {
        if (self::$settingsCache === null) {
            $settings = [];
            try {
                if (class_exists('SettingsHelper')) {
                    $settings = SettingsHelper::get(self::SETTINGS_GROUP, null, []);
                }
            } catch (\Throwable $e) {
                $settings = [];
            }
            self::$settingsCache = is_array($settings) ? $settings : [];
        }

        return self::$settingsCache;
    }

    public static function isEnabled() {
        $settings = self::settings();
        return !empty($settings['enable_reactions']);
    }

    public static function allowGuests() {
        $settings = self::settings();
        return !empty($settings['reactions_allow_guests']);
    }

    public static function hasCustomSet() {
        $settings = self::settings();
        return !empty($settings['reactions_custom_set']);
    }

    public static function defaultSet() {
        return [
            [
                'icon' => '👍',
                'title' => defined('LANG_HELPER_POSTREACTIONS_LIKE') ? LANG_HELPER_POSTREACTIONS_LIKE : 'Нравится'
            ],
            [
                'icon' => '❤️',
                'title' => defined('LANG_HELPER_POSTREACTIONS_LOVE') ? LANG_HELPER_POSTREACTIONS_LOVE : 'Люблю'
            ],
            [
                'icon' => '🔥',
                'title' => defined('LANG_HELPER_POSTREACTIONS_FIRE') ? LANG_HELPER_POSTREACTIONS_FIRE : 'Огонь'
            ],
            [
                'icon' => '😂',
                'title' => defined('LANG_HELPER_POSTREACTIONS_FUNNY') ? LANG_HELPER_POSTREACTIONS_FUNNY : 'Смешно'
            ],
            [
                'icon' => '😮',
                'title' => defined('LANG_HELPER_POSTREACTIONS_WOW') ? LANG_HELPER_POSTREACTIONS_WOW : 'Вау'
            ],
            [
                'icon' => '😢',
                'title' => defined('LANG_HELPER_POSTREACTIONS_SAD') ? LANG_HELPER_POSTREACTIONS_SAD : 'Грустно'
            ],
        ];
    }

    public static function getSet() {
        if (self::$setCache !== null) {
            return self::$setCache;
        }

        $items = [];
        $settings = self::settings();

        if (self::hasCustomSet() && !empty($settings['reactions_list']) && is_array($settings['reactions_list'])) {
            foreach ($settings['reactions_list'] as $item) {
                if (is_array($item)) {
                    $icon = trim((string)($item['icon'] ?? ''));
                    $title = trim((string)($item['title'] ?? ''));
                } else {
                    $icon = trim((string)$item);
                    $title = '';
                }

                if ($icon === '') {
                    continue;
                }

                $items[] = [
                    'key' => $icon,
                    'icon' => $icon,
                    'title' => $title !== '' ? $title : $icon
                ];
            }
        }

        if (empty($items)) {
            foreach (self::defaultSet() as $item) {
                $items[] = [
                    'key' => $item['icon'],
                    'icon' => $item['icon'],
                    'title' => $item['title']
                ];
            }
        }

        self::$setCache = array_slice($items, 0, 12);

        return self::$setCache;
    }

    public static function getKeys() {
        return array_map(function ($item) {
            return $item['key'];
        }, self::getSet());
    }

    public static function normalizeKey($key) {
        $key = trim((string)$key);
        return str_replace(["\u{FE0F}", "\u{FE0E}"], '', $key);
    }

    public static function resolveKey($reaction) {
        if (!is_string($reaction) || $reaction === '') {
            return null;
        }

        foreach (self::getSet() as $item) {
            if ($item['key'] === $reaction) {
                return $item['key'];
            }
        }

        $normalized = self::normalizeKey($reaction);
        foreach (self::getSet() as $item) {
            if (self::normalizeKey($item['key']) === $normalized) {
                return $item['key'];
            }
        }

        return null;
    }

    public static function isValid($reaction) {
        return self::resolveKey($reaction) !== null;
    }

    public static function summarize($summary) {
        $normalized = [];
        if (is_array($summary)) {
            foreach ($summary as $key => $count) {
                $norm = self::normalizeKey($key);
                if ($norm === '') {
                    continue;
                }
                $normalized[$norm] = ($normalized[$norm] ?? 0) + (int)$count;
            }
        }

        $result = [];
        foreach (self::getSet() as $item) {
            $result[$item['key']] = $normalized[self::normalizeKey($item['key'])] ?? 0;
        }

        return $result;
    }

    public static function canCurrentUserReact() {
        if (!self::isEnabled()) {
            return false;
        }

        if (self::isCurrentUserBanned()) {
            return false;
        }

        $isLoggedIn = isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;

        if (!$isLoggedIn) {
            return self::allowGuests();
        }

        if (!empty($_SESSION['is_admin'])) {
            return true;
        }

        if (class_exists('AuthHelper')) {
            return AuthHelper::can('post_reaction');
        }

        return false;
    }

    public static function isCurrentUserBanned() {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0 || !class_exists('UserBanHelper')) {
            return false;
        }

        return UserBanHelper::isBanned($userId);
    }

    public static function actorKey() {
        if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0) {
            return 'u:' . (int)$_SESSION['user_id'];
        }

        $sessionId = function_exists('session_id') ? (string)session_id() : '';
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

        return 'g:' . sha1($sessionId . '|' . $ip);
    }

    public static function clearCache() {
        self::$settingsCache = null;
        self::$setCache = null;
    }
}
