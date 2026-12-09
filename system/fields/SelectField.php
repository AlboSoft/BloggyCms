<?php

class SelectField extends BaseField {

    public function getType(): string {
        return 'select';
    }

    public function getName(): string {
        return LANG_FIELD_SELECT_TITLE;
    }

    public function renderInput($value, $entityType, $entityId): string {
        $safeValue = ($value === null) ? '' : $value;

        $required = isset($this->config['required']) && $this->config['required'] ? 'required' : '';
        $options = $this->config['options'] ?? [];

        $fieldName = 'field_' . ($this->systemName ?? '');

        $html = "<select name='{$fieldName}' class='form-select form-select-sm' {$required}>";
        $html .= "<option value=''>" . LANG_FIELD_SELECT_DEFAULT_OPTION . "</option>";

        foreach ($options as $optionValue => $optionLabel) {
            $selected = ($safeValue == $optionValue) ? 'selected' : '';
            $html .= "<option value='" . html($optionValue, ENT_QUOTES, 'UTF-8') . "' {$selected}>" .
                     html($optionLabel, ENT_QUOTES, 'UTF-8') . "</option>";
        }

        $html .= "</select>";
        return $html;
    }

    public function renderDisplay($value, $entityType, $entityId): string {
        if (empty($value) && $value !== '0') {
            return '<span class="text-muted">' . LANG_FIELD_SELECT_NOT_SELECTED . '</span>';
        }

        $options = $this->config['options'] ?? [];
        $label = $options[$value] ?? $value;

        return "<span class='field-select'>" . html($label, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    public function renderList($value, $entityType, $entityId): string {
        if (empty($value) && $value !== '0') {
            return '<span class="text-muted">-</span>';
        }

        $options = $this->config['options'] ?? [];
        $label = $options[$value] ?? $value;

        return "<span class='badge bg-secondary'>" . html($label, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    public function validate($value): bool {
        if (isset($this->config['required']) && $this->config['required']) {
            if (empty($value) && $value !== '0') {
                return false;
            }
        }

        if (!empty($value) && $value !== '0') {
            $options = $this->config['options'] ?? [];
            if (!isset($options[$value])) {
                return false;
            }
        }

        return true;
    }

    public function getShortcode(): string {
        $systemName = $this->getSystemName();
        $entityType = $this->getEntityType();

        $shortcodeName = $entityType . '_' . $systemName;

        Shortcodes::add($shortcodeName, function($attrs, $content = null) {
            if ($content !== null) {
                return $this->renderPairedSelectShortcode($attrs, $content);
            }
            return $this->renderSimpleSelectShortcode($attrs);
        });

        return $shortcodeName;
    }

    private function renderSimpleSelectShortcode($attrs): string {
        $entityId = $attrs['id'] ?? $this->entityId;
        $value = $this->getValue($entityId);

        if ($value === null || $value === '') {
            return $attrs['default'] ?? '';
        }

        $options = $this->config['options'] ?? [];
        $displayValue = $options[$value] ?? $value;

        if (isset($attrs['return']) && $attrs['return'] === 'value') {
            return html($value, ENT_QUOTES, 'UTF-8');
        }

        return html($displayValue, ENT_QUOTES, 'UTF-8');
    }

    private function renderPairedSelectShortcode($attrs, $content): string {
        $entityId = $attrs['id'] ?? $this->entityId;
        $value = $this->getValue($entityId);

        if ($value === null || $value === '') {
            return $attrs['default'] ?? '';
        }

        $options = $this->config['options'] ?? [];
        $displayValue = $options[$value] ?? $value;

        $result = $content;
        $result = str_replace('{value}', html($value, ENT_QUOTES, 'UTF-8'), $result);
        $result = str_replace('{label}', html($displayValue, ENT_QUOTES, 'UTF-8'), $result);

        return $result;
    }

    public function getSettingsForm(): string {
        $options = $this->config['options'] ?? [];
        $optionsText = '';

        foreach ($options as $value => $label) {
            $optionsText .= html($value, ENT_QUOTES, 'UTF-8') . "|" .
                           html($label, ENT_QUOTES, 'UTF-8') . "\n";
        }

        $defaultValue = html($this->config['default_value'] ?? '', ENT_QUOTES, 'UTF-8');

        return "
            <div class='mb-3'>
                <label class='form-label'>" . LANG_FIELD_SELECT_OPTIONS_LABEL . "</label>
                <textarea class='form-control' name='config[options_text]' rows='6' placeholder='" . LANG_FIELD_SELECT_OPTIONS_PLACEHOLDER . "'>" . trim($optionsText) . "</textarea>
                <div class='form-text'>" . LANG_FIELD_SELECT_OPTIONS_HINT . "</div>
            </div>
            <div class='mb-3'>
                <label class='form-label'>" . LANG_FIELD_SELECT_DEFAULT_LABEL . "</label>
                <input type='text' class='form-control' name='config[default_value]' value='{$defaultValue}' placeholder='" . LANG_FIELD_SELECT_DEFAULT_PLACEHOLDER . "'>
                <div class='form-text'>" . LANG_FIELD_SELECT_DEFAULT_HINT . "</div>
            </div>
        ";
    }

    public function processConfig($config) {
        if (isset($config['options_text'])) {
            $options = [];
            $lines = explode("\n", $config['options_text']);
            foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line)) {
                    $parts = explode('|', $line, 2);
                    if (count($parts) === 2) {
                        $key = trim($parts[0]);
                        $value = trim($parts[1]);
                        if (!empty($key) && !empty($value)) {
                            $options[$key] = $value;
                        }
                    }
                }
            }
            $config['options'] = $options;
            unset($config['options_text']);
        }
        return $config;
    }

    public function prepareConfigForForm(array $config): array {
        if (isset($config['options']) && is_array($config['options'])) {
            $optionsText = '';
            foreach ($config['options'] as $value => $label) {
                $optionsText .= html($value, ENT_QUOTES, 'UTF-8') . "|" .
                               html($label, ENT_QUOTES, 'UTF-8') . "\n";
            }
            $config['options_text'] = trim($optionsText);
        }
        return $config;
    }
}