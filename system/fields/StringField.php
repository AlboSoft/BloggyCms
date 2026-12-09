<?php

class StringField extends BaseField {

    public function getType(): string {
        return 'string';
    }

    public function getName(): string {
        return LANG_FIELD_STRING_TITLE;
    }

    public function renderInput($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        $placeholder = $this->config['placeholder'] ?? '';
        $maxlength = $this->config['maxlength'] ?? '';
        $required = isset($this->config['required']) && $this->config['required'] ? 'required' : '';

        $fieldName = 'field_' . ($this->systemName ?? '');

        return "
            <input type='text' 
                   name='{$fieldName}' 
                   value='" . html($safeValue, ENT_QUOTES, 'UTF-8') . "'
                   class='form-control form-control-sm'
                   placeholder='" . html($placeholder, ENT_QUOTES, 'UTF-8') . "'
                   " . ($maxlength ? "maxlength='{$maxlength}'" : "") . "
                   {$required}>
        ";
    }

    public function renderDisplay($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        return "<span class='field-string'>" . html($safeValue, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    public function renderList($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        $truncated = mb_strlen($safeValue) > 50 ? mb_substr($safeValue, 0, 50) . '...' : $safeValue;
        return "<span title='" . html($safeValue, ENT_QUOTES, 'UTF-8') . "'>" . html($truncated, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    public function validate($value): bool {
        if (isset($this->config['required']) && $this->config['required'] && empty($value) && $value !== '0') {
            return false;
        }

        if (!empty($this->config['maxlength']) && mb_strlen($value) > $this->config['maxlength']) {
            return false;
        }

        if (!empty($this->config['pattern']) && !preg_match($this->config['pattern'], $value)) {
            return false;
        }

        return true;
    }

    public function getShortcode(): string {
        $systemName = $this->getSystemName();
        $entityType = $this->getEntityType();

        $shortcodeName = $entityType . '_' . $systemName;

        Shortcodes::add($shortcodeName, function($attrs) {
            return $this->renderStringShortcode($attrs);
        });

        return $shortcodeName;
    }

    private function renderStringShortcode($attrs): string {
        $entityId = $attrs['id'] ?? $this->entityId;
        $value = $this->getValue($entityId);

        if ($value === null || $value === '') {
            return $attrs['default'] ?? '';
        }

        $formattedValue = $value;

        if (isset($attrs['uppercase']) && $attrs['uppercase'] === 'true') {
            $formattedValue = mb_strtoupper($formattedValue);
        }

        if (isset($attrs['lowercase']) && $attrs['lowercase'] === 'true') {
            $formattedValue = mb_strtolower($formattedValue);
        }

        if (isset($attrs['capitalize']) && $attrs['capitalize'] === 'true') {
            $formattedValue = mb_convert_case($formattedValue, MB_CASE_TITLE);
        }

        if (isset($attrs['maxlength'])) {
            $maxLength = (int)$attrs['maxlength'];
            if (mb_strlen($formattedValue) > $maxLength) {
                $formattedValue = mb_substr($formattedValue, 0, $maxLength) . '...';
            }
        }

        return html($formattedValue, ENT_QUOTES, 'UTF-8');
    }

    public function getSettingsForm(): string {
        $placeholder = html($this->config['placeholder'] ?? '', ENT_QUOTES, 'UTF-8');
        $maxlength = html($this->config['maxlength'] ?? '', ENT_QUOTES, 'UTF-8');
        $pattern = html($this->config['pattern'] ?? '', ENT_QUOTES, 'UTF-8');
        $defaultValue = html($this->config['default_value'] ?? '', ENT_QUOTES, 'UTF-8');

        return "
            <div class='row'>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_STRING_PLACEHOLDER_LABEL . "</label>
                        <input type='text' class='form-control' name='config[placeholder]' value='{$placeholder}'>
                    </div>
                </div>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_STRING_MAXLENGTH_LABEL . "</label>
                        <input type='number' class='form-control' name='config[maxlength]' value='{$maxlength}' min='1'>
                    </div>
                </div>
            </div>
            <div class='row'>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_STRING_PATTERN_LABEL . "</label>
                        <input type='text' class='form-control' name='config[pattern]' value='{$pattern}' placeholder='" . LANG_FIELD_STRING_PATTERN_PLACEHOLDER . "'>
                    </div>
                </div>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_STRING_DEFAULT_LABEL . "</label>
                        <input type='text' class='form-control' name='config[default_value]' value='{$defaultValue}'>
                    </div>
                </div>
            </div>
        ";
    }
}