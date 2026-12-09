<?php

abstract class BaseField {

    protected $config = [];

    protected $systemName = '';

    protected $entityType = '';

    protected $entityId = 0;

    protected $db;

    public function __construct($config = [], $db = null) {
        $this->config = $config;
        $this->db = $db;
    }

    const OPTION_SHOW_IN_POST = 'show_in_post';
    const OPTION_SHOW_IN_LIST = 'show_in_list';
    const OPTION_REQUIRED = 'required';
    const OPTION_PLACEHOLDER = 'placeholder';

    abstract public function getType(): string;

    abstract public function getName(): string;

    abstract public function renderInput($value, $entityType, $entityId): string;

    abstract public function renderDisplay($value, $entityType, $entityId): string;

    abstract public function renderList($value, $entityType, $entityId): string;

    public function validate($value): bool {
        if ($this->isRequired() && empty($value)) {
            return false;
        }
        return true;
    }

    public function setDatabase($db): void {
        $this->db = $db;
    }

    public function processValue($value) {
        return $value;
    }

    public function prepareConfigForForm(array $config): array {
        return $config;
    }

    public function processFileUpload($fileData, $currentValue = null) {
        return $currentValue;
    }

    public function getShortcode(): string {
        return $this->getDefaultShortcode();
    }

    protected function getDefaultShortcode(): string {
        $systemName = $this->getSystemName();
        $entityType = $this->getEntityType();

        $shortcodeName = $entityType . '_' . $systemName;

        Shortcodes::add($shortcodeName, function($attrs) use ($systemName, $entityType) {
            return $this->renderShortcode($attrs);
        });

        return $shortcodeName;
    }

    public function getValuesArray($value): array {
        return [$value];
    }

    public function getIterableData($value, $entityType, $entityId): array {
        $values = $this->getValuesArray($value);
        $options = $this->config['options'] ?? [];

        $result = [];
        foreach ($values as $index => $itemValue) {
            $result[] = [
                'value' => $itemValue,
                'label' => $options[$itemValue] ?? $itemValue,
                'index' => $index + 1,
                'is_first' => $index === 0,
                'is_last' => $index === count($values) - 1,
                'is_even' => ($index + 1) % 2 === 0,
                'is_odd' => ($index + 1) % 2 !== 0,
                'total' => count($values)
            ];
        }

        return $result;
    }

    public function renderShortcode($attrs): string {
        if (!$this->db) {
            return '';
        }

        $entityId = $attrs['id'] ?? $this->entityId;
        $value = $this->getValue($entityId);

        if ($value === null || $value === '') {
            return $attrs['default'] ?? '';
        }

        return $this->formatShortcodeValue($value, $attrs);
    }

    protected function formatShortcodeValue($value, $attrs): string {
        return htmlspecialchars($value);
    }

    public function getValue($entityId = null): ?string {
        if (!$this->systemName || !$this->entityType || !$this->db) {
            return null;
        }

        if (!$entityId) {
            $entityId = $this->entityId;
        }

        if (!$entityId) {
            return null;
        }

        $fieldModel = new FieldModel($this->db);
        return $fieldModel->getFieldValue($this->entityType, $entityId, $this->systemName);
    }

    public function setEntityContext($entityType, $entityId): void {
        $this->entityType = $entityType;
        $this->entityId = $entityId;
    }

    public function getEntityType(): string {
        return $this->entityType;
    }

    public function requiresFileUpload(): bool {
        return false;
    }

    public function handleDelete($currentValue) {
        return null;
    }

    public function showInPost(): bool {
        return (bool)($this->config[self::OPTION_SHOW_IN_POST] ?? true);
    }

    public function showInList(): bool {
        return (bool)($this->config[self::OPTION_SHOW_IN_LIST] ?? false);
    }

    public function isRequired(): bool {
        return (bool)($this->config[self::OPTION_REQUIRED] ?? false);
    }

    public function getPlaceholder(): string {
        return $this->config[self::OPTION_PLACEHOLDER] ?? '';
    }

    public function getSettingsForm(): string {
        return $this->getStandardSettingsForm();
    }

    protected function getStandardSettingsForm(): string {
        $required = $this->isRequired() ? 'checked' : '';
        $showInPost = $this->showInPost() ? 'checked' : '';
        $showInList = $this->showInList() ? 'checked' : '';
        $placeholder = htmlspecialchars($this->getPlaceholder());

        return "
            <div class='row'>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <div class='form-check'>
                            <input class='form-check-input' type='checkbox' name='config[required]' value='1' {$required}>
                            <label class='form-check-label'>" . LANG_CORE_BASEFIELD_LABEL_REQUIRED . "</label>
                        </div>
                    </div>
                </div>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <div class='form-check'>
                            <input class='form-check-input' type='checkbox' name='config[show_in_post]' value='1' {$showInPost}>
                            <label class='form-check-label'>" . LANG_CORE_BASEFIELD_LABEL_SHOW_IN_POST . "</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class='row'>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <div class='form-check'>
                            <input class='form-check-input' type='checkbox' name='config[show_in_list]' value='1' {$showInList}>
                            <label class='form-check-label'>" . LANG_CORE_BASEFIELD_LABEL_SHOW_IN_LIST . "</label>
                        </div>
                    </div>
                </div>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_CORE_BASEFIELD_LABEL_PLACEHOLDER . "</label>
                        <input type='text' class='form-control' name='config[placeholder]' value='{$placeholder}'>
                    </div>
                </div>
            </div>
        ";
    }

    public function getAdminColumns(): array {
        return [];
    }

    public function getSystemName(): string {
        return $this->systemName;
    }

    public function getConfig(): array {
        return $this->config;
    }

    public function setSystemName(string $systemName): void {
        $this->systemName = $systemName;
    }

    public function setConfig(array $config): void {
        $this->config = $config;
    }

    public function setEntity(string $entityType, int $entityId): void {
        $this->entityType = $entityType;
        $this->entityId = $entityId;
    }
}