<?php

class FieldManager {

    private $db;

    private static $fieldClasses = [];

    private $registeredShortcodes = [];

    private $fieldsPath;

    private static $loaded = false;

    public function __construct($db) {
        $this->db = $db;
        $this->fieldsPath = SYSTEM_PATH . '/fields';

        if (!self::$loaded) {
            $this->loadFieldClasses();
            self::$loaded = true;
        }
    }

    private function loadFieldClasses(): void {
        self::$fieldClasses = [];

        $this->loadCoreFields();
    }

    private function loadCoreFields(): void {
        if (!is_dir($this->fieldsPath)) {
            mkdir($this->fieldsPath, 0755, true);
        }

        $files = glob($this->fieldsPath . '/*.php') ?: [];

        foreach ($files as $file) {
            $className = pathinfo($file, PATHINFO_FILENAME);

            require_once $file;

            if (class_exists($className)) {
                try {
                    $instance = new $className();
                    if ($instance instanceof BaseField) {
                        $type = $instance->getType();
                        if (!isset(self::$fieldClasses[$type])) {
                            self::$fieldClasses[$type] = $className;
                        }
                    }
                } catch (Exception $e) {}
            }
        }
    }

    public function registerFieldShortcodes(): void {
        try {
            $fieldModel = new FieldModel($this->db);
            $allFields = $fieldModel->getAll();

            foreach ($allFields as $field) {
                if (!$field['is_active']) {
                    continue;
                }

                $this->registerFieldShortcode($field);
            }
        } catch (Exception $e) {

        }
    }

    private function registerFieldShortcode(array $field): void {
        $fieldInstance = $this->getFieldInstance($field['type'], json_decode($field['config'] ?? '{}', true));

        if (!$fieldInstance) {
            return;
        }

        $fieldInstance->setDatabase($this->db);
        $fieldInstance->setSystemName($field['system_name']);
        $fieldInstance->setEntityContext($field['entity_type'], 0);

        $shortcodeName = $fieldInstance->getShortcode();
        $this->registeredShortcodes[$field['id']] = $shortcodeName;
    }

    public function getFieldShortcode($fieldId): ?string {
        return $this->registeredShortcodes[$fieldId] ?? null;
    }

    public function getRegisteredShortcodes(): array {
        return $this->registeredShortcodes;
    }

    public function processFieldValue($field, $postData, $filesData, $currentValues = []) {
        $deleteKey = 'field_' . $field['system_name'] . '_delete';

        if (!is_array($field) || !isset($field['type']) || !isset($field['system_name'])) {
            throw new Exception(LANG_CORE_FIELDMANAGER_ERROR_INVALID_FIELD_DATA);
        }

        $fieldType = $field['type'];
        $systemName = $field['system_name'];
        $config = is_array($field['config']) ? $field['config'] : json_decode($field['config'] ?? '{}', true);

        $fieldInstance = $this->getFieldInstance($fieldType, $config);
        if (!$fieldInstance) {
            return null;
        }

        $fieldInstance->setSystemName($systemName);

        $currentValue = $currentValues[$systemName] ?? null;

        if ($fieldInstance->requiresFileUpload()) {
            $fileKey = 'field_' . $systemName;
            $deleteKey = $fileKey . '_delete';

            if (isset($postData[$deleteKey])) {
                if ($postData[$deleteKey] == '1' || $postData[$deleteKey] === 'on') {
                    if (method_exists($fieldInstance, 'handleDelete')) {
                        $fieldInstance->handleDelete($currentValue);
                        return null;
                    }
                    return null;
                }
            }

            if (isset($filesData[$fileKey]) && !empty($filesData[$fileKey]['tmp_name'])) {
                try {
                    return $fieldInstance->processFileUpload($filesData[$fileKey], $currentValue);
                } catch (Exception $e) {
                    throw $e;
                }
            }

            return $currentValue;
        } else {
            $postKey = 'field_' . $systemName;

            if ($fieldType === 'flag') {
                $value = isset($postData[$postKey]) ? $postData[$postKey] : '0';
                return $fieldInstance->processValue($value);
            }
            else if (isset($postData[$postKey])) {
                $value = $postData[$postKey];
                return $fieldInstance->processValue($value);
            }
        }

        return null;
    }

    public function getCurrentFieldValues($entityType, $entityId) {
        $fieldModel = new Field($this->db);
        $fields = $fieldModel->getActiveByEntityType($entityType);
        $values = [];

        foreach ($fields as $field) {
            $values[$field['system_name']] = $fieldModel->getFieldValue($entityType, $entityId, $field['system_name']);
        }

        return $values;
    }

    public function processFieldConfig(string $type, array $config) {
        $field = $this->getFieldInstance($type, $config);
        if (!$field) {
            return $config;
        }

        if (method_exists($field, 'processConfig')) {
            return $field->processConfig($config);
        }

        return $config;
    }

    public function validateFieldValue($field, $value, $postData, $filesData): array {
        if (!is_array($field) || !isset($field['type']) || !isset($field['system_name'])) {
            return ['is_valid' => false, 'message' => LANG_CORE_FIELDMANAGER_ERROR_INVALID_FIELD_DATA];
        }

        $fieldType = $field['type'];
        $systemName = $field['system_name'];
        $config = is_array($field['config']) ? $field['config'] : json_decode($field['config'] ?? '{}', true);

        $fieldInstance = $this->getFieldInstance($fieldType, $config);
        if (!$fieldInstance) {
            return ['is_valid' => true];
        }

        $fieldInstance->setSystemName($systemName);

        if ($fieldInstance->requiresFileUpload()) {
            $fileKey = 'field_' . $systemName;
            $fileData = $filesData[$fileKey] ?? null;

            if (isset($config['required']) && $config['required']) {
                $deleteKey = $fileKey . '_delete';
                $isDeleting = isset($postData[$deleteKey]) && $postData[$deleteKey];

                if (!$isDeleting && (empty($fileData) || empty($fileData['tmp_name'])) && empty($value)) {
                    return [
                        'is_valid' => false,
                        'message' => sprintf(LANG_CORE_FIELDMANAGER_ERROR_FIELD_REQUIRED, $field['name'])
                    ];
                }
            }
        } else {
            $postKey = 'field_' . $systemName;

            if ($fieldType === 'flag') {
                $fieldValue = isset($postData[$postKey]) ? $postData[$postKey] : '0';
            } else {
                $fieldValue = $postData[$postKey] ?? null;
            }

            if (isset($config['required']) && $config['required'] && empty($fieldValue)) {
                return [
                    'is_valid' => false,
                    'message' => sprintf(LANG_CORE_FIELDMANAGER_ERROR_FIELD_REQUIRED, $field['name'])
                ];
            }
            if (!empty($fieldValue) && !$fieldInstance->validate($fieldValue)) {
                return [
                    'is_valid' => false,
                    'message' => sprintf(LANG_CORE_FIELDMANAGER_ERROR_FIELD_INVALID, $field['name'])
                ];
            }
        }

        return ['is_valid' => true];
    }

    public function registerFieldType(string $type, string $className): void {
        self::$fieldClasses[$type] = $className;
    }

    public function getFieldInstance(string $type, $config = []): ?BaseField {
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $config = $decoded;
            } else {
                $config = [];
            }
        }

        if (!is_array($config)) {
            $config = [];
        }

        if (!isset(self::$fieldClasses[$type])) {
            return null;
        }

        $className = self::$fieldClasses[$type];
        if (!class_exists($className)) {
            return null;
        }

        try {
            $instance = new $className($config);

            if (!($instance instanceof BaseField)) {
                return null;
            }

            return $instance;

        } catch (Exception $e) {
            return null;
        }
    }

    public function getAvailableFieldTypes(): array {
        $types = [];
        foreach (self::$fieldClasses as $type => $className) {
            $instance = $this->getFieldInstance($type);
            if ($instance) {
                $types[$type] = $instance->getName();
            }
        }

        asort($types);

        return $types;
    }

    private function createWrapperInstance(string $type, array $config, string $className): ?BaseField {
        try {
            $instance = new $className($config);

            return new class($instance, $type, $config, $this->db) extends BaseField {
                private $wrappedInstance;
                private $typeName;

                public function __construct($instance, $typeName, $config, $db) {
                    parent::__construct($config, $db);
                    $this->wrappedInstance = $instance;
                    $this->typeName = $typeName;
                }

                public function getType(): string {
                    return $this->typeName;
                }

                public function getName(): string {
                    if (method_exists($this->wrappedInstance, 'getName')) {
                        return $this->wrappedInstance->getName();
                    }
                    return $this->typeName;
                }

                public function renderInput($value, $entityType, $entityId): string {
                    if (method_exists($this->wrappedInstance, 'renderInput')) {
                        return $this->wrappedInstance->renderInput($value, $entityType, $entityId);
                    }
                    return "<input type='text' name='field_{$this->systemName}' value='" . htmlspecialchars($value) . "'>";
                }

                public function renderDisplay($value, $entityType, $entityId): string {
                    if (method_exists($this->wrappedInstance, 'renderDisplay')) {
                        return $this->wrappedInstance->renderDisplay($value, $entityType, $entityId);
                    }
                    return htmlspecialchars($value);
                }

                public function renderList($value, $entityType, $entityId): string {
                    if (method_exists($this->wrappedInstance, 'renderList')) {
                        return $this->wrappedInstance->renderList($value, $entityType, $entityId);
                    }
                    return htmlspecialchars(mb_strlen($value) > 50 ? mb_substr($value, 0, 50) . '...' : $value);
                }

                public function getShortcode(): string {
                    $shortcodeName = $this->entityType . '_' . $this->systemName;

                    Shortcodes::add($shortcodeName, function($attrs) {
                        return $this->renderShortcode($attrs);
                    });

                    return $shortcodeName;
                }
            };

        } catch (Exception $e) {
            return null;
        }
    }

    public function renderFieldInput(string $type, string $systemName, $value, array $config, string $entityType, int $entityId): string {
        $field = $this->getFieldInstance($type, $config);
        if (!$field) {
            return "<input type='text' name='field_{$systemName}' value='" . htmlspecialchars($value) . "' class='form-control form-control-sm'>";
        }

        $field->setSystemName($systemName);
        $field->setEntity($entityType, $entityId);
        return $field->renderInput($value, $entityType, $entityId);
    }

    public function renderFieldDisplay(string $type, $value, array $config, string $entityType, int $entityId): string {
        $field = $this->getFieldInstance($type, $config);
        if (!$field) {
            return htmlspecialchars($value ?? '');
        }

        $field->setSystemName('');
        $field->setEntity($entityType, $entityId);
        $field->setConfig($config);

        return $field->renderDisplay($value ?? '', $entityType, $entityId);
    }

    public function renderFieldList(string $type, $value, array $config, string $entityType, int $entityId): string {
        $field = $this->getFieldInstance($type, $config);
        if (!$field) {
            $truncated = mb_strlen($value) > 50 ? mb_substr($value, 0, 50) . '...' : $value;
            return htmlspecialchars($truncated);
        }

        $field->setEntity($entityType, $entityId);
        return $field->renderList($value, $entityType, $entityId);
    }

    public function getFieldSettingsForm(string $type, array $config = []): string {
        $field = $this->getFieldInstance($type, $config);
        if (!$field) {
            return '<div class="alert alert-warning">' . LANG_CORE_FIELDMANAGER_SETTINGS_NOT_FOUND . '</div>';
        }

        return $field->getSettingsForm();
    }

    public function getRegisteredFieldTypes(): array {
        return array_keys(self::$fieldClasses);
    }

    public function isFieldTypeRegistered(string $type): bool {
        return isset(self::$fieldClasses[$type]);
    }

    public function handleFileUpload($fieldType, $fileData, $currentValue = null, $config = []) {
        $field = $this->getFieldInstance($fieldType, $config);
        if (!$field || !method_exists($field, 'handleUpload')) {
            throw new Exception(sprintf(LANG_CORE_FIELDMANAGER_ERROR_UPLOAD_NOT_SUPPORTED, $fieldType));
        }

        return $field->handleUpload($fileData, $currentValue);
    }

    public function handleFileDelete($fieldType, $currentValue, $config = []) {
        $field = $this->getFieldInstance($fieldType, $config);
        if (!$field || !method_exists($field, 'handleDelete')) {
            throw new Exception(sprintf(LANG_CORE_FIELDMANAGER_ERROR_DELETE_NOT_SUPPORTED, $fieldType));
        }

        return $field->handleDelete($currentValue);
    }

    public function getFieldsForPostDisplay($entityType) {
        $fieldModel = new Field($this->db);
        $fields = $fieldModel->getActiveByEntityType($entityType);

        return array_filter($fields, function($field) {
            return $field['show_in_post'] == 1;
        });
    }

    public function getFieldsForListDisplay($entityType) {
        $fieldModel = new Field($this->db);
        $fields = $fieldModel->getActiveByEntityType($entityType);

        return array_filter($fields, function($field) {
            return $field['show_in_list'] == 1;
        });
    }
}