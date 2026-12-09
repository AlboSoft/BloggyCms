<?php

class ProfileVisibilityHelper {

    private static $settings = null;

    public static function settings() {
        if (self::$settings === null) {
            $settings = [];

            try {
                if (class_exists('SettingsHelper')) {
                    $settings = SettingsHelper::get('controller_users', null, []);
                }
            } catch (\Throwable $e) {
                $settings = [];
            }

            self::$settings = is_array($settings) ? $settings : [];
        }

        return self::$settings;
    }

    public static function isUsersListHiddenForGuests() {
        $settings = self::settings();
        return !empty($settings['hide_users_list_from_guests']);
    }

    public static function showBannedUsers() {
        $settings = self::settings();

        if (!array_key_exists('show_banned_users', $settings)) {
            return true;
        }

        return !empty($settings['show_banned_users']);
    }

    public static function adminProfilesVisibleToGuests() {
        $settings = self::settings();
        return !empty($settings['admin_profile_for_guests']);
    }

    public static function isProfileHidden($user) {
        if (empty($user)) {
            return false;
        }

        $viewerId = (int)($_SESSION['user_id'] ?? 0);
        $viewerIsAdmin = !empty($_SESSION['is_admin']);

        if ($viewerIsAdmin || ($viewerId > 0 && $viewerId === (int)$user['id'])) {
            return false;
        }

        if (($user['status'] ?? 'active') === 'banned' && !self::showBannedUsers()) {
            return true;
        }

        $isAdminProfile = !empty($user['is_admin']);

        if ($viewerId <= 0) {
            if (self::isUsersListHiddenForGuests()) {
                return !($isAdminProfile && self::adminProfilesVisibleToGuests());
            }

            return !empty($user['profile_hide_guests']);
        }

        return !empty($user['profile_hide_members']);
    }

    public static function isUsersListHidden() {
        return (int)($_SESSION['user_id'] ?? 0) <= 0 && self::isUsersListHiddenForGuests();
    }

    public static function clearCache() {
        self::$settings = null;
    }
}
