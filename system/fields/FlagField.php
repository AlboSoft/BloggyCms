<?php

class FlagField extends BaseField {

    public function getType(): string {
        return 'flag';
    }

    public function getName(): string {
        return LANG_FIELD_FLAG_TITLE;
    }

    public function renderInput($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? false : (bool)$value;

        $required = isset($this->config['required']) && $this->config['required'] ? 'required' : '';
        $label = $this->config['label'] ?? LANG_FIELD_FLAG_DEFAULT_LABEL;

        $checked = $safeValue ? 'checked' : '';

        $fieldName = 'field_' . ($this->systemName ?? '');

        return "
            <div class='form-check form-switch'>
                <input type='hidden' name='{$fieldName}' value='0'>
                <input type='checkbox' 
                       name='{$fieldName}' 
                       value='1'
                       class='form-check-input'
                       {$checked}
                       {$required}>
                <label class='form-check-label'>" . html($label, ENT_QUOTES, 'UTF-8') . "</label>
            </div>
        ";
    }

    public function renderDisplay($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? false : (bool)$value;

        $trueText = $this->config['true_text'] ?? LANG_FIELD_FLAG_TRUE_TEXT;
        $falseText = $this->config['false_text'] ?? LANG_FIELD_FLAG_FALSE_TEXT;

        if ($safeValue) {
            return "<span class='badge bg-success'>" . bloggy_icon('bs', 'check-lg', '1em', 'currentColor', 'me-1') . html($trueText, ENT_QUOTES, 'UTF-8') . "</span>";
        } else {
            return "<span class='badge bg-secondary'>" . bloggy_icon('bs', 'x', '1em', 'currentColor', 'me-1') . html($falseText, ENT_QUOTES, 'UTF-8') . "</span>";
        }
    }

    public function renderList($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? false : (bool)$value;

        if ($safeValue) {
            return bloggy_icon('bs', 'check-circle-fill', '1em', 'currentColor', 'text-success');
        } else {
            return bloggy_icon('bs', 'x-circle-fill', '1em', 'currentColor', 'text-secondary');
        }
    }

    public function processValue($value) {
        if ($value === '1' || $value === 1 || $value === true) {
            return 1;
        } else {
            return 0;
        }
    }

    public function getSettingsForm(): string {
        $label = html($this->config['label'] ?? LANG_FIELD_FLAG_DEFAULT_LABEL, ENT_QUOTES, 'UTF-8');
        $trueText = html($this->config['true_text'] ?? LANG_FIELD_FLAG_TRUE_TEXT, ENT_QUOTES, 'UTF-8');
        $falseText = html($this->config['false_text'] ?? LANG_FIELD_FLAG_FALSE_TEXT, ENT_QUOTES, 'UTF-8');
        $defaultValue = isset($this->config['default_value']) && $this->config['default_value'] ? 'checked' : '';

        return "
            <div class='row'>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_FLAG_LABEL_LABEL . "</label>
                        <input type='text' class='form-control' name='config[label]' value='{$label}'>
                    </div>
                </div>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_FLAG_DEFAULT_LABEL . "</label>
                        <div class='form-check pt-2'>
                            <input class='form-check-input' type='checkbox' name='config[default_value]' id='default_value' {$defaultValue}>
                            <label class='form-check-label' for='default_value'>
                                " . LANG_FIELD_FLAG_DEFAULT_CHECKBOX . "
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class='row'>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_FLAG_TRUE_TEXT_LABEL . "</label>
                        <input type='text' class='form-control' name='config[true_text]' value='{$trueText}'>
                    </div>
                </div>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_FLAG_FALSE_TEXT_LABEL . "</label>
                        <input type='text' class='form-control' name='config[false_text]' value='{$falseText}'>
                    </div>
                </div>
            </div>
        ";
    }
}