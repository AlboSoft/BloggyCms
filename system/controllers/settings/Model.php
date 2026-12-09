<?php

class SettingsModel implements ModelAPI {

    use APIAware;

    protected $allowedAPIMethods = [
        'get'
    ];

    private $db;
    private static $cache = [];

    public function __construct($db) {
        $this->db = $db;
    }

    public function get($group) {

        if (isset(self::$cache[$group])) {
            return self::$cache[$group];
        }

        $result = $this->db->fetch(
            "SELECT settings FROM settings WHERE group_key = ?",
            [$group]
        );

        $settings = $result ? json_decode($result['settings'], true) : [];

        self::$cache[$group] = $settings;

        return $settings;
    }

    public function save($group, $settings) {
        $settings = $this->normalizeBooleanValues($settings);

        $existing = $this->db->fetch(
            "SELECT id, settings FROM settings WHERE group_key = ? ORDER BY id DESC LIMIT 1",
            [$group]
        );

        $jsonOptions = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        $settingsJson = json_encode($settings, $jsonOptions);

        if ($existing) {
            $this->db->query(
                "UPDATE settings SET settings = ?, updated_at = NOW() WHERE id = ?",
                [$settingsJson, $existing['id']]
            );
        } else {
            $this->db->query(
                "INSERT INTO settings (group_key, settings) VALUES (?, ?)",
                [$group, $settingsJson]
            );
        }

        self::$cache[$group] = $settings;

        if (class_exists('SettingsHelper')) {
            SettingsHelper::updateCache($group, $settings);
        }

        return true;
    }

    private function normalizeBooleanValues($data) {
        if (is_bool($data)) {
            return $data ? 1 : 0;
        }

        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->normalizeBooleanValues($value);
            }
        }

        return $data;
    }

    public function getAllGroups() {
        return $this->db->fetchAll("SELECT group_key FROM settings");
    }

    public function merge($group, $newSettings) {
        $currentSettings = $this->get($group);
        $mergedSettings = array_merge($currentSettings, $newSettings);
        return $this->save($group, $mergedSettings);
    }
}