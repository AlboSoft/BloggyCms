<?php

class SettingsHelper {

    private static $cache = [];

    private static $model = null;

    private static function getModel() {
        if (self::$model === null) {
            self::$model = new SettingsModel(Database::getInstance());
        }
        return self::$model;
    }

    public static function get($group, $key = null, $default = null) {
        if (!is_string($group)) {
            return $key === null ? [] : $default;
        }

        if (array_key_exists($group, self::$cache)) {
        } else {
            try {
                $model = self::getModel();
                $settings = $model->get($group);
                self::$cache[$group] = is_array($settings) ? $settings : [];
            } catch (\Exception $e) {
                self::$cache[$group] = [];
            }
        }

        if ($key === null) {
            $result = self::$cache[$group];
            return $result;
        }

        if (!is_string($key)) {
            return $default;
        }

        $result = self::$cache[$group][$key] ?? $default;
        return $result;
    }

    public static function clearCache($group = null) {
        if ($group === null) {
            self::$cache = [];
        } else {
            unset(self::$cache[$group]);
        }
    }

    public static function getCurrentTemplate() {
        $templateFromDb = self::get('general', 'template');
        if ($templateFromDb) {
            return $templateFromDb;
        }

        return defined('DEFAULT_TEMPLATE') ? DEFAULT_TEMPLATE : 'default';
    }

    public static function getBaseUrl() {
        return defined('BASE_URL') ? BASE_URL : 'http://localhost';
    }

    public static function updateCache($group, $settings) {
        self::$cache[$group] = $settings;
    }

    public static function save($group, $settings) {
        foreach ($settings as $key => $value) {
            if (is_array($value)) {
                $settings[$key] = implode(',', $value);
            }
        }

        $model = self::getModel();
        $result = $model->save($group, $settings);

        self::updateCache($group, $settings);

        return $result;
    }

    public static function getAllGroups() {
        $model = self::getModel();
        return $model->getAllGroups();
    }

    public static function merge($group, $newSettings) {
        $model = self::getModel();
        $result = $model->merge($group, $newSettings);

        if ($result) {
            $updatedSettings = $model->get($group);
            self::updateCache($group, $updatedSettings);
        }

        return $result;
    }
}