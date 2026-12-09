<?php

class NumberField extends BaseField {

    public function getType(): string {
        return 'number';
    }

    public function getName(): string {
        return LANG_FIELD_NUMBER_TITLE;
    }

    public function renderInput($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        $min = html($this->config['min'] ?? '', ENT_QUOTES, 'UTF-8');
        $max = html($this->config['max'] ?? '', ENT_QUOTES, 'UTF-8');
        $step = html($this->config['step'] ?? '1', ENT_QUOTES, 'UTF-8');
        $placeholder = html($this->config['placeholder'] ?? '', ENT_QUOTES, 'UTF-8');
        $required = isset($this->config['required']) && $this->config['required'] ? 'required' : '';

        $fieldName = 'field_' . ($this->systemName ?? '');

        return "
            <input type='number' 
                   name='{$fieldName}' 
                   value='" . html($safeValue, ENT_QUOTES, 'UTF-8') . "'
                   class='form-control'
                   placeholder='{$placeholder}'
                   min='{$min}'
                   max='{$max}'
                   step='{$step}'
                   {$required}>
        ";
    }

    public function renderDisplay($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        return "<span class='field-number'>" . html($safeValue, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    public function renderList($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        return "<span class='field-number'>" . html($safeValue, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    public function validate($value): bool {
        if (isset($this->config['required']) && $this->config['required']) {
            if ($value === null || $value === '') {
                return false;
            }
        }

        if ($value !== null && $value !== '') {
            if (!is_numeric($value)) {
                return false;
            }

            $numericValue = (float)$value;

            if (isset($this->config['min']) && $this->config['min'] !== '') {
                if ($numericValue < (float)$this->config['min']) {
                    return false;
                }
            }

            if (isset($this->config['max']) && $this->config['max'] !== '') {
                if ($numericValue > (float)$this->config['max']) {
                    return false;
                }
            }
        }

        return true;
    }

    public function processValue($value) {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_numeric($value)) {
            if (is_float($value)) {
                return (float)$value;
            }
            return (int)$value;
        }

        return $value;
    }

    public function getSettingsForm(): string {
        $min = html($this->config['min'] ?? '', ENT_QUOTES, 'UTF-8');
        $max = html($this->config['max'] ?? '', ENT_QUOTES, 'UTF-8');
        $step = html($this->config['step'] ?? '1', ENT_QUOTES, 'UTF-8');
        $placeholder = html($this->config['placeholder'] ?? '', ENT_QUOTES, 'UTF-8');
        $defaultValue = html($this->config['default_value'] ?? '', ENT_QUOTES, 'UTF-8');

        return "
            <div class='row'>
                <div class='col-md-4'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_NUMBER_MIN_LABEL . "</label>
                        <input type='number' class='form-control' name='config[min]' value='{$min}'>
                    </div>
                </div>
                <div class='col-md-4'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_NUMBER_MAX_LABEL . "</label>
                        <input type='number' class='form-control' name='config[max]' value='{$max}'>
                    </div>
                </div>
                <div class='col-md-4'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_NUMBER_STEP_LABEL . "</label>
                        <input type='number' class='form-control' name='config[step]' value='{$step}' step='0.01'>
                    </div>
                </div>
            </div>
            <div class='row'>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_NUMBER_PLACEHOLDER_LABEL . "</label>
                        <input type='text' class='form-control' name='config[placeholder]' value='{$placeholder}'>
                    </div>
                </div>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_NUMBER_DEFAULT_LABEL . "</label>
                        <input type='number' class='form-control' name='config[default_value]' value='{$defaultValue}'>
                    </div>
                </div>
            </div>
        ";
    }
}