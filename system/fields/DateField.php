<?php

class DateField extends BaseField {

    public function getType(): string {
        return 'date';
    }

    public function getName(): string {
        return LANG_FIELD_DATE_TITLE;
    }

    public function renderInput($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        $required = isset($this->config['required']) && $this->config['required'] ? 'required' : '';
        $format = $this->config['format'] ?? 'Y-m-d';

        $dateValue = '';
        if (!empty($safeValue)) {
            $timestamp = strtotime($safeValue);
            if ($timestamp !== false) {
                $dateValue = date('Y-m-d', $timestamp);
            }
        }

        $fieldName = 'field_' . ($this->systemName ?? '');

        return "
            <input type='date' 
                   name='{$fieldName}' 
                   value='" . html($dateValue, ENT_QUOTES, 'UTF-8') . "'
                   class='form-control form-control-sm'
                   {$required}>
        ";
    }

    public function renderDisplay($value, $entityType, $entityId): string {
        if (empty($value) && $value !== '0') {
            return '<span class="text-muted">' . LANG_FIELD_DATE_NOT_SPECIFIED . '</span>';
        }

        $format = $this->config['format'] ?? 'd.m.Y';
        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return '<span class="text-muted">' . LANG_FIELD_DATE_INVALID_FORMAT . '</span>';
        }

        $formattedDate = date($format, $timestamp);

        return "<span class='field-date'>" . html($formattedDate, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    public function renderList($value, $entityType, $entityId): string {
        if (empty($value) && $value !== '0') {
            return '<span class="text-muted">-</span>';
        }

        $format = $this->config['format'] ?? 'd.m.Y';
        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return '<span class="text-muted">-</span>';
        }

        $formattedDate = date($format, $timestamp);

        return "<span class='field-date'>" . html($formattedDate, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    public function getSettingsForm(): string {
        $format = html($this->config['format'] ?? 'd.m.Y', ENT_QUOTES, 'UTF-8');
        $defaultValue = html($this->config['default_value'] ?? '', ENT_QUOTES, 'UTF-8');

        return "
            <div class='row'>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_DATE_FORMAT_LABEL . "</label>
                        <input type='text' class='form-control' name='config[format]' value='{$format}' placeholder='d.m.Y'>
                        <div class='form-text'>" . LANG_FIELD_DATE_FORMAT_HINT . "</div>
                    </div>
                </div>
                <div class='col-md-6'>
                    <div class='mb-3'>
                        <label class='form-label'>" . LANG_FIELD_DATE_DEFAULT_LABEL . "</label>
                        <input type='date' class='form-control' name='config[default_value]' value='{$defaultValue}'>
                        <div class='form-text'>" . LANG_FIELD_DATE_DEFAULT_HINT . "</div>
                    </div>
                </div>
            </div>
        ";
    }
}