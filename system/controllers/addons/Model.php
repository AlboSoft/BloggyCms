<?php

class AddonModel implements ModelAPI {

    use APIAware;

    protected $allowedAPIMethods = [
        'getAll',
        'getById',
        'getBySystemName',
        'isInstalled',
        'getInstalledVersion'
    ];

    private $db;
    private $tableName;

    public function __construct($db) {
        $this->db = $db;
        $this->tableName = $this->db->getPrefix() . 'installed_addons';
    }

    public function getAll() {
        $sql = "SELECT * FROM `{$this->tableName}` ORDER BY installed_at DESC";
        return $this->db->fetchAll($sql);
    }

    public function getById($id) {
        $sql = "SELECT * FROM `{$this->tableName}` WHERE id = ?";
        return $this->db->fetch($sql, [$id]);
    }

    public function getBySystemName($systemName) {
        $sql = "SELECT * FROM `{$this->tableName}` WHERE system_name = ?";
        return $this->db->fetch($sql, [$systemName]);
    }

    public function isInstalled($systemName) {
        $sql = "SELECT id FROM `{$this->tableName}` WHERE system_name = ?";
        $result = $this->db->fetch($sql, [$systemName]);
        return !empty($result);
    }

    public function getInstalledVersion($systemName) {
        $sql = "SELECT version_string FROM `{$this->tableName}` WHERE system_name = ?";
        $result = $this->db->fetch($sql, [$systemName]);
        return $result ? $result['version_string'] : null;
    }

    public function register($packageInfo) {
        $sql = "INSERT INTO `{$this->tableName}` (
            system_name, title, version_major, version_minor, version_build,
            version_string, author_name, author_url, author_email, description,
            type, installed_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        $this->db->query($sql, [
            $packageInfo['system_name'],
            $packageInfo['title'],
            $packageInfo['version_major'],
            $packageInfo['version_minor'],
            $packageInfo['version_build'],
            $packageInfo['version_string'],
            $packageInfo['author_name'] ?? null,
            $packageInfo['author_url'] ?? null,
            $packageInfo['author_email'] ?? null,
            $packageInfo['description'] ?? null,
            $packageInfo['type'] ?? 'install'
        ]);

        return $this->db->lastInsertId();
    }

    public function update($systemName, $packageInfo) {
        $sql = "UPDATE `{$this->tableName}` SET
            title = ?,
            version_major = ?,
            version_minor = ?,
            version_build = ?,
            version_string = ?,
            author_name = ?,
            author_url = ?,
            author_email = ?,
            description = ?,
            type = ?,
            updated_at = NOW()
            WHERE system_name = ?";

        return $this->db->query($sql, [
            $packageInfo['title'],
            $packageInfo['version_major'],
            $packageInfo['version_minor'],
            $packageInfo['version_build'],
            $packageInfo['version_string'],
            $packageInfo['author_name'] ?? null,
            $packageInfo['author_url'] ?? null,
            $packageInfo['author_email'] ?? null,
            $packageInfo['description'] ?? null,
            $packageInfo['type'] ?? 'update',
            $systemName
        ]);
    }

    public function delete($id) {
        $sql = "DELETE FROM `{$this->tableName}` WHERE id = ?";
        return $this->db->query($sql, [$id]);
    }

    public function deleteBySystemName($systemName) {
        $sql = "DELETE FROM `{$this->tableName}` WHERE system_name = ?";
        return $this->db->query($sql, [$systemName]);
    }

    public function getCount() {
        $sql = "SELECT COUNT(*) as count FROM `{$this->tableName}`";
        $result = $this->db->fetch($sql);
        return $result['count'] ?? 0;
    }

    public function exists($systemName) {
        $sql = "SELECT id FROM `{$this->tableName}` WHERE system_name = ?";
        $result = $this->db->fetch($sql, [$systemName]);
        return !empty($result);
    }
}