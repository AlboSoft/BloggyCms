<?php

abstract class AdminForm {

    protected $db;

    protected $data = [];

    protected $errors = [];

    protected $isSubmitted = false;

    protected $rawData = [];

    protected $files = [];

    public function __construct($db = null) {
        $this->db = $db ?: (Database::getInstance() ?? null);
    }

    public function getTitle(): string {
        return '';
    }

    abstract public function getFieldsets(): array;

    public function getFieldMapping(): array {
        $mapping = [];
        $fieldsets = $this->getFieldsets();

        foreach ($fieldsets as $fieldset) {
            if (!method_exists($fieldset, 'getFields')) {
                continue;
            }
            foreach ($fieldset->getFields() as $field) {
                if (!is_object($field) || !method_exists($field, 'getName')) {
                    continue;
                }
                $name = $field->getName();
                if (!$name || ($field instanceof FieldAlert)) {
                    continue;
                }
                $mapping[$name] = [
                    'storage' => method_exists($field, 'getStorage') ? $field->getStorage() : 'field',
                    'db_field' => method_exists($field, 'getDbField') ? $field->getDbField() : $name,
                    'json_key' => method_exists($field, 'getJsonKey') ? ($field->getJsonKey() ?: $name) : $name,
                ];
            }
        }

        return $mapping;
    }

    public function render(array $currentData = []): string {
        $fieldsets = $this->getFieldsets();
        $html = CsrfToken::field(get_class($this));

        foreach ($fieldsets as $fieldset) {
            $html .= $fieldset->render($currentData);
        }

        return $html;
    }

    public function handleRequest(array $postData, array $files = []): bool {
        $this->isSubmitted = true;
        $this->rawData = $postData;
        $this->files = $files;

        $token = (string)($postData['csrf_token'] ?? '');
        if (!$this->verifyCsrfToken($token) && !CsrfToken::verifyRequest(get_class($this))) {
            $this->addError('csrf_token', 'Invalid CSRF token');
            return false;
        }

        $this->data = $this->prepareData($postData, $files);
        $this->validate();

        return $this->isValid();
    }

    public function prepareData(array $postData, array $files): array {
        $result = [
            'fields' => [],
            'json' => []
        ];

        $mapping = $this->getFieldMapping();

        foreach ($mapping as $fieldName => $config) {
            $value = $postData[$fieldName] ?? null;
            $storage = $config['storage'] ?? 'field';

            switch ($storage) {
                case 'field':
                    $dbField = $config['db_field'] ?? $fieldName;
                    $result['fields'][$dbField] = $value;
                    break;

                case 'json':
                    $jsonKey = $config['json_key'] ?? $fieldName;
                    $result['json'][$jsonKey] = $value;
                    break;
            }
        }

        return $result;
    }

    public function validate(): void {
        $fieldsets = $this->getFieldsets();
        foreach ($fieldsets as $fieldset) {
            if (!method_exists($fieldset, 'getFields')) {
                continue;
            }
            foreach ($fieldset->getFields() as $field) {
                if (!is_object($field) || !method_exists($field, 'getName')) {
                    continue;
                }
                $name = $field->getName();
                $options = method_exists($field, 'getOptions') ? $field->getOptions() : [];
                $label = !empty($options['title']) ? $options['title'] : $name;

                $dbField = method_exists($field, 'getDbField') ? $field->getDbField() : $name;
                $val = $this->data['fields'][$dbField]
                    ?? $this->data['json'][$name]
                    ?? $this->rawData[$name]
                    ?? ($this->rawData['settings'][$name] ?? null);

                if (method_exists($field, 'isRequired') && $field->isRequired()) {
                    if ($val === null || (is_string($val) && trim($val) === '') || (is_array($val) && empty($val))) {
                        $this->addError($name, sprintf('%s is required', $label));
                        continue;
                    }
                }

                if (!empty($options['maxlength']) && is_string($val) && mb_strlen($val) > (int)$options['maxlength']) {
                    $this->addError($name, sprintf('%s exceeds maximum length (%d)', $label, (int)$options['maxlength']));
                }
            }
        }
    }

    public function isValid(): bool {
        return empty($this->errors);
    }

    public function getData(): array {
        return $this->data;
    }

    public function getFieldsData(): array {
        return $this->data['fields'] ?? [];
    }

    public function getJsonData(): array {
        return $this->data['json'] ?? [];
    }

    public function getErrors(): array {
        return $this->errors;
    }

    protected function addError(string $field, string $message): void {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }

    public function isSubmitted(): bool {
        return $this->isSubmitted;
    }

    public function getCsrfToken(): string {
        return CsrfToken::generate(get_class($this));
    }

    public function verifyCsrfToken(string $token): bool {
        return CsrfToken::verify($token, get_class($this));
    }

    public function populate(array $data): array {
        $formData = [];
        $mapping = $this->getFieldMapping();

        foreach ($mapping as $fieldName => $config) {
            $storage = $config['storage'] ?? 'field';

            if ($storage === 'field') {
                $dbField = $config['db_field'] ?? $fieldName;
                $formData[$fieldName] = $data[$dbField] ?? null;
            } elseif ($storage === 'json') {
                $jsonKey = $config['json_key'] ?? $fieldName;
                $jsonData = $data['settings'] ?? [];
                if (is_string($jsonData)) {
                    $jsonData = json_decode($jsonData, true) ?: [];
                }
                $formData[$fieldName] = $jsonData[$jsonKey] ?? null;
            }
        }

        return $formData;
    }
}