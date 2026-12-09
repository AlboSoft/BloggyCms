<?php

class FieldModel implements ModelAPI {

    use APIAware;

    protected $allowedAPIMethods = [
        'getByEntityType',
        'getActiveByEntityType',
        'getFieldBySystemName',
        'getFieldValue',
        'getFieldValues',
        'getFieldTypes',
        'renderFieldDisplay',
        'renderFieldList'
    ];

    private $db;
    private $fieldManager;

    public function __construct($db) {
        $this->db = $db;
        $this->fieldManager = new FieldManager($db);
    }

    public function getAll() {
        return $this->db->fetchAll("
            SELECT f.*, 
                   COUNT(fv.id) as usage_count 
            FROM fields f 
            LEFT JOIN field_values fv ON f.id = fv.field_id 
            GROUP BY f.id 
            ORDER BY f.entity_type, f.sort_order, f.name
        ");
    }

    public function getFieldBySystemName($systemName, $entityType) {
        return $this->db->fetch(
            "SELECT * FROM fields WHERE system_name = ? AND entity_type = ?",
            [$systemName, $entityType]
        );
    }

    public function getByEntityType($entityType) {
        return $this->db->fetchAll("
            SELECT * FROM fields 
            WHERE entity_type = ? 
            ORDER BY sort_order, name
        ", [$entityType]);
    }

    public function getActiveByEntityType($entityType) {
        return $this->db->fetchAll("
            SELECT * FROM fields 
            WHERE entity_type = ? AND is_active = 1 
            ORDER BY sort_order, name
        ", [$entityType]);
    }

    public function getById($id) {
        return $this->db->fetch("SELECT * FROM fields WHERE id = ?", [$id]);
    }

    public function getFieldValues($entityId, $entityType) {
        $result = $this->db->fetchAll("
            SELECT f.system_name, fv.value 
            FROM field_values fv 
            JOIN fields f ON fv.field_id = f.id 
            WHERE fv.entity_type = ? AND fv.entity_id = ?
        ", [$entityType, $entityId]);

        $values = [];
        foreach ($result as $row) {
            $values[$row['system_name']] = $row['value'];
        }

        return $values;
    }

    public function getFieldValue($entityType, $entityId, $fieldSystemName) {
        $result = $this->db->fetch("
            SELECT fv.value 
            FROM field_values fv 
            JOIN fields f ON fv.field_id = f.id 
            WHERE fv.entity_type = ? AND fv.entity_id = ? AND f.system_name = ?
        ", [$entityType, $entityId, $fieldSystemName]);

        return $result ? $result['value'] : null;
    }

    public function create($data) {

        if (!isset($data['system_name']) || !isset($data['entity_type'])) {
            throw new Exception('Отсутствуют обязательные поля system_name или entity_type');
        }

        $existing = $this->db->fetch(
            "SELECT COUNT(*) as count FROM fields WHERE system_name = ? AND entity_type = ?",
            [$data['system_name'], $data['entity_type']]
        );

        if ($existing['count'] > 0) {
            throw new Exception('Поле с таким системным именем уже существует для этого типа сущности');
        }

        $sql = "INSERT INTO fields (name, system_name, type, entity_type, description, is_required, is_active, sort_order, config, show_in_post, show_in_list) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->query($sql, [
            $data['name'] ?? '',
            $data['system_name'],
            $data['type'] ?? 'string',
            $data['entity_type'],
            $data['description'] ?? '',
            $data['is_required'] ?? 0,
            $data['is_active'] ?? 1,
            $data['sort_order'] ?? 0,
            $data['config'] ?? '{}',
            $data['show_in_post'] ?? 1,
            $data['show_in_list'] ?? 0
        ]);

        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        if (!isset($data['system_name'])) {
            throw new Exception('Отсутствует обязательное поле system_name');
        }

        $currentField = $this->getById($id);
        if (!$currentField) {
            throw new Exception('Поле не найдено');
        }

        $existing = $this->db->fetch(
            "SELECT COUNT(*) as count FROM fields WHERE system_name = ? AND entity_type = ? AND id != ?",
            [$data['system_name'], $currentField['entity_type'], $id]
        );

        if ($existing['count'] > 0) {
            throw new Exception('Поле с таким системным именем уже существует для этого типа сущности');
        }

        $sql = "UPDATE fields SET 
            name = ?, system_name = ?, type = ?, description = ?, 
            is_required = ?, is_active = ?, sort_order = ?, config = ?, 
            show_in_post = ?, show_in_list = ? 
            WHERE id = ?";

        return $this->db->query($sql, [
            $data['name'] ?? '',
            $data['system_name'],
            $data['type'] ?? 'string',
            $data['description'] ?? '',
            $data['is_required'] ?? 0,
            $data['is_active'] ?? 0,
            $data['sort_order'] ?? 0,
            $data['config'] ?? '{}',
            $data['show_in_post'] ?? 1,
            $data['show_in_list'] ?? 0,
            $id
        ]);
    }

    public function delete($id) {
        $this->db->query("DELETE FROM field_values WHERE field_id = ?", [$id]);
        return $this->db->query("DELETE FROM fields WHERE id = ?", [$id]);
    }

    public function getCountByEntityType($entityType) {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM fields WHERE entity_type = ?",
            [$entityType]
        );
        return $result['count'];
    }

    public function getFieldTypes() {
        return $this->fieldManager->getAvailableFieldTypes();
    }

    public function renderFieldInput($field, $value, $entityType, $entityId): string {
        $config = [];

        if (isset($field['config'])) {
            if (is_string($field['config'])) {
                $decoded = json_decode($field['config'], true);
                $config = is_array($decoded) ? $decoded : [];
            } elseif (is_array($field['config'])) {
                $config = $field['config'];
            }
        }

        return $this->fieldManager->renderFieldInput(
            $field['type'],
            $field['system_name'],
            $value,
            $config,
            $entityType,
            $entityId
        );
    }

    public function renderFieldDisplay($field, $value, $entityType, $entityId): string {
        $config = json_decode($field['config'] ?? '{}', true);
        return $this->fieldManager->renderFieldDisplay(
            $field['type'],
            $value,
            $config,
            $entityType,
            $entityId
        );
    }

    public function renderFieldList($field, $value, $entityType, $entityId): string {
        $config = json_decode($field['config'] ?? '{}', true);
        return $this->fieldManager->renderFieldList(
            $field['type'],
            $value,
            $config,
            $entityType,
            $entityId
        );
    }

    public function saveFieldValue($entityType, $entityId, $fieldSystemName, $value) {
        $field = $this->getFieldBySystemName($fieldSystemName, $entityType);

        if (!$field) {
            return false;
        }

        $fieldId = $field['id'];

        $existing = $this->db->fetch(
            "SELECT id FROM field_values WHERE field_id = ? AND entity_type = ? AND entity_id = ?",
            [$fieldId, $entityType, $entityId]
        );

        if ($value === null || $value === '') {
            if ($existing) {
                return $this->db->query(
                    "DELETE FROM field_values WHERE field_id = ? AND entity_type = ? AND entity_id = ?",
                    [$fieldId, $entityType, $entityId]
                );
            }
            return true;
        }

        if ($existing) {
            return $this->db->query(
                "UPDATE field_values SET value = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE field_id = ? AND entity_type = ? AND entity_id = ?",
                [$value, $fieldId, $entityType, $entityId]
            );
        } else {
            return $this->db->query(
                "INSERT INTO field_values (field_id, entity_type, entity_id, value) 
                VALUES (?, ?, ?, ?)",
                [$fieldId, $entityType, $entityId, $value]
            );
        }
    }

    public function processFieldConfig($fieldType, $config) {
        return $this->fieldManager->processFieldConfig($fieldType, $config);
    }
}