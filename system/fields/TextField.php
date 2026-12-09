<?php

class TextField extends BaseField {

    public function getType(): string {
        return 'text';
    }

    public function getName(): string {
        return LANG_FIELD_TEXT_TITLE;
    }

    public function renderInput($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        $placeholder = html($this->config['placeholder'] ?? '', ENT_QUOTES, 'UTF-8');
        $rows = html($this->config['rows'] ?? '4', ENT_QUOTES, 'UTF-8');
        $required = isset($this->config['required']) && $this->config['required'] ? 'required' : '';

        $fieldName = 'field_' . ($this->systemName ?? '');

        return "
            <textarea name='{$fieldName}' 
                      class='form-control'
                      rows='{$rows}'
                      placeholder='{$placeholder}'
                      {$required}>" . html($safeValue, ENT_QUOTES, 'UTF-8') . "</textarea>
        ";
    }

    public function renderDisplay($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        return "<div class='field-text'>" . nl2br(html($safeValue, ENT_QUOTES, 'UTF-8')) . "</div>";
    }

    public function renderList($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        $truncated = mb_strlen($safeValue) > 100 ? mb_substr($safeValue, 0, 100) . '...' : $safeValue;
        return "<span title='" . html($safeValue, ENT_QUOTES, 'UTF-8') . "'>" .
               html($truncated, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    public function validate($value): bool {
        if (isset($this->config['required']) && $this->config['required']) {
            if (($value === null || $value === '') && $value !== '0') {
                return false;
            }
        }

        if (!empty($this->config['maxlength']) && mb_strlen($value) > $this->config['maxlength']) {
            return false;
        }

        if (!empty($this->config['minlength']) && mb_strlen($value) < $this->config['minlength']) {
            return false;
        }

        return true;
    }

    public function processValue($value) {
        return ($value === null) ? '' : $value;
    }

    public function getSettingsForm(): string {
        $placeholder = html($this->config['placeholder'] ?? '', ENT_QUOTES, 'UTF-8');
        $rows = html($this->config['rows'] ?? '4', ENT_QUOTES, 'UTF-8');
        $defaultValue = html($this->config['default_value'] ?? '', ENT_QUOTES, 'UTF-8');

        return "
            <div class='row'>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_TEXT_PLACEHOLDER_LABEL . "</label>
                        <input type='text' class='form-control' name='config[placeholder]' value='{$placeholder}'>
                    </div>
                </div>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_TEXT_ROWS_LABEL . "</label>
                        <input type='number' class='form-control' name='config[rows]' value='{$rows}' min='1' max='20'>
                    </div>
                </div>
            </div>
            <div class='mb-3'>
                <label class='form-label'>" . LANG_FIELD_TEXT_DEFAULT_LABEL . "</label>
                <textarea class='form-control' name='config[default_value]' rows='3'>{$defaultValue}</textarea>
            </div>
        ";
    }
}