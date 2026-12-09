<?php

class Database {

    private $connection;

    private $prefix = '';

    private static $instance = null;

    public function __construct() {
        try {
            $initCommandAttr = PHP_VERSION_ID >= 80500
                ? \Pdo\Mysql::ATTR_INIT_COMMAND
                : PDO::MYSQL_ATTR_INIT_COMMAND;

            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
                DB_USER,
                DB_PASS,
                [$initCommandAttr => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"]
            );
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $this->prefix = defined('DB_PREFIX') ? DB_PREFIX : '';

        } catch(PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new RuntimeException("Database connection failed. Please check logs.", 0, $e);
        }
    }

    private function prefixTable($table) {
        if (empty($this->prefix) || strpos($table, $this->prefix) === 0) {
            return $table;
        }
        return $this->prefix . $table;
    }

    private function addPrefixToSql($sql) {
        if (empty($this->prefix)) {
            return $sql;
        }

        $skipTables = [
            'INFORMATION_SCHEMA', 'performance_schema', 'mysql', 'sys',
            'CURRENT_TIMESTAMP', 'CURRENT_DATE', 'CURRENT_TIME',
            'NULL', 'TRUE', 'FALSE'
        ];

        $sql = preg_replace_callback(
            '/(FROM|JOIN|INTO|UPDATE|TABLE(?:\s+IF\s+(?:NOT\s+)?EXISTS)?|REFERENCES|DELETE\s+FROM)\s+`?([a-zA-Z_][a-zA-Z0-9_]*)`?/i',
            function($matches) use ($skipTables) {
                $keyword = $matches[1];
                $tableName = $matches[2];

                if (in_array(strtoupper($tableName), $skipTables)) {
                    return $matches[0];
                }

                if (strpos($tableName, $this->prefix) === 0) {
                    return $matches[0];
                }

                if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $tableName)) {
                    return $matches[0];
                }

                return $keyword . ' `' . $this->prefix . $tableName . '`';
            },
            $sql
        );

        return $sql;
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function query($sql, $params = []) {
        $sql = $this->addPrefixToSql($sql);

        $stmt = $this->connection->prepare($sql);

        foreach ($params as $key => $value) {
            $paramType = PDO::PARAM_STR;

            if (is_int($value)) {
                $paramType = PDO::PARAM_INT;
            } elseif (is_bool($value)) {
                $paramType = PDO::PARAM_BOOL;
            } elseif (is_null($value)) {
                $paramType = PDO::PARAM_NULL;
            }

            if (is_int($key)) {
                $stmt->bindValue($key + 1, $value, $paramType);
            } else {
                $stmt->bindValue($key, $value, $paramType);
            }
        }

        $stmt->execute();
        return $stmt;
    }

    public function fetch($sql, $params = []) {
        return $this->query($sql, $params)->fetch(PDO::FETCH_ASSOC);
    }

    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }

    public function update($table, $data, $where) {
        $table = $this->prefixTable($table);

        $fields = [];
        $values = [];

        foreach ($data as $field => $value) {
            $fields[] = "$field = ?";
            $values[] = $value;
        }

        $whereParts = [];
        foreach ($where as $field => $value) {
            $whereParts[] = "$field = ?";
            $values[] = $value;
        }

        $sql = "UPDATE `{$table}` SET " . implode(', ', $fields);
        if (!empty($whereParts)) {
            $sql .= " WHERE " . implode(' AND ', $whereParts);
        }

        return $this->query($sql, $values)->rowCount();
    }

    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }

    public function commit() {
        return $this->connection->commit();
    }

    public function rollBack() {
        return $this->connection->rollBack();
    }

    public function insert($table, $data) {
        $table = $this->prefixTable($table);

        $data = Event::filter('db.insert.before.' . $table, $data);

        $columns = array_keys($data);
        $values = array_values($data);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = "INSERT INTO `{$table}` (" . implode(', ', $columns) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";

        $result = $this->query($sql, $values);

        Event::trigger('db.insert.after.' . $table, [
            'id' => $this->lastInsertId(),
            'data' => $data,
            'result' => $result
        ]);

        return $result;
    }

    public function delete($table, $conditions) {
        $table = $this->prefixTable($table);

        $whereParts = [];
        $values = [];

        foreach ($conditions as $column => $value) {
            $whereParts[] = "{$column} = ?";
            $values[] = $value;
        }

        $sql = "DELETE FROM `{$table}` WHERE " . implode(' AND ', $whereParts);

        return $this->query($sql, $values);
    }

    public function fetchValue($sql, $params = []) {
        $result = $this->fetch($sql, $params);
        if ($result) {
            return reset($result);
        }
        return null;
    }

    public function checkUtf8mb4Support() {
        try {
            $result = $this->fetch("SHOW VARIABLES LIKE 'character_set_database'");
            $charset = $result['Value'] ?? '';
            return stripos($charset, 'utf8mb4') !== false;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getTableCharset($tableName) {
        try {
            $tableName = $this->prefixTable($tableName);
            $result = $this->fetch("SHOW CREATE TABLE `{$tableName}`");
            $createTable = $result['Create Table'] ?? '';

            if (preg_match('/CHARSET=([a-zA-Z0-9_]+)/', $createTable, $matches)) {
                return $matches[1];
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function convertTableToUtf8mb4($tableName) {
        try {
            $tableName = $this->prefixTable($tableName);
            $sql = "ALTER TABLE `{$tableName}` 
                    CONVERT TO CHARACTER SET utf8mb4 
                    COLLATE utf8mb4_unicode_ci";

            return $this->query($sql);
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getPrefix() {
        return $this->prefix;
    }
}