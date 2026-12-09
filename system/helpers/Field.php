<?php

abstract class Field {

    protected $name;

    protected $options;

    public function __construct($name, $options = []) {
        $this->name = $name;
        $this->options = array_merge([
            'title' => '',
            'hint' => '',
            'default' => '',
            'required' => false,
            'placeholder' => '',
            'class' => '',
            'attributes' => [],
            'show' => null,
            'show_class' => 'field-conditional',
            'column' => null,
            'full_width' => false,
            'storage' => 'field',
            'db_field' => null,
            'json_key' => null
        ], $options);

        if ($this->options['db_field'] === null) {
            $this->options['db_field'] = $name;
        }
    }

    public function getName() {
        return $this->name;
    }

    public function getDbField() {
        return $this->options['db_field'];
    }

    public function getStorage() {
        return $this->options['storage'];
    }

    public function getJsonKey() {
        return $this->options['json_key'];
    }

    public function isRequired() {
        return $this->options['required'];
    }

    public function getOptions() {
        return $this->options;
    }

    public function getColumnWidth() {
        return $this->options['column'] ?? null;
    }

    public function isFullWidth() {
        if (isset($this->options['full_width']) && $this->options['full_width'] === true) {
            return true;
        }

        if ($this instanceof FieldAlert) {
            return true;
        }

        if (isset($this->options['column']) && $this->options['column'] == 12) {
            return true;
        }

        return false;
    }

    abstract public function render($currentValue = null);

    protected function getAttributes() {
        $attrs = [];

        if ($this->options['admin_mode'] ?? false) {
            $attrs['name'] = $this->name;
        } else {
            $attrs['name'] = "settings[{$this->name}]";
        }

        $isMultiple = !empty($this->options['attributes']['multiple']) && $this->options['attributes']['multiple'] === true;

        if ($isMultiple) {
            $attrs['name'] .= '[]';
        }

        if ($this instanceof FieldSelect) {
            $attrs['class'] = "form-select {$this->options['class']}";
        } else {
            $attrs['class'] = "form-control {$this->options['class']}";
        }

        $attrs['placeholder'] = $this->options['placeholder'];

        if ($this->options['required']) {
            $attrs['required'] = 'required';
        }

        foreach ($this->options['attributes'] as $key => $value) {
            if ($key === 'multiple' && $value === true) {
                $attrs['multiple'] = 'multiple';
            } elseif ($key === 'size') {
                $attrs['size'] = (int)$value;
            } else {
                $attrs[$key] = $value;
            }
        }

        $attributesString = '';
        foreach ($attrs as $key => $value) {
            if ($value === '' || $value === null) {
                continue;
            }
            if ($value === true) {
                $attributesString .= " {$key}";
            } else {
                $attributesString .= " {$key}=\"" . htmlspecialchars($value) . "\"";
            }
        }

        return $attributesString;
    }

    protected function renderFieldGroup($fieldHtml, $formData = []) {
        $requiredBadge = $this->options['required'] ? ' <span class="text-danger">*</span>' : '';
        $hint = $this->options['hint'] ? '<div class="form-text">' . htmlspecialchars($this->options['hint']) . '</div>' : '';

        $conditionalAttrs = $this->getConditionalAttributes($formData);

        $dependencyIndicator = '';
        if ($this->isConditional()) {
            $dependencyIndicator = $this->renderDependencyIndicator($formData);
        }

        $conditionalClass = $this->isConditional() ? 'field-dependent' : '';
        $columnDataAttr = $this->getColumnWidth() ? ' data-column="' . $this->getColumnWidth() . '"' : '';

        return "
        <div class=\"mb-3 {$conditionalClass}\" data-field-name=\"{$this->name}\"{$columnDataAttr} {$conditionalAttrs}>
            {$dependencyIndicator}
            <label class=\"form-label\">{$this->options['title']}{$requiredBadge}</label>
            {$fieldHtml}
            {$hint}
        </div>";
    }

    protected function renderDependencyIndicator($formData) {
        $showCondition = $this->options['show'] ?? null;
        if (empty($showCondition)) {
            return '';
        }

        $parentField = $this->extractParentFieldFromCondition($showCondition);
        if (!$parentField) {
            return '';
        }

        $isVisible = $this->shouldShow($formData);
        $visibilityClass = $isVisible ? '' : 'dependency-hidden';

        return '';
    }

    protected function extractParentFieldFromCondition($condition) {
        if (preg_match('/^field:(\w+)/', $condition, $matches)) {
            return $matches[1];
        }
        return null;
    }

    protected function getParentFieldTitle($parentFieldName) {
        return $parentFieldName;
    }

    public function getTitle() {
        return $this->options['title'] ?? '';
    }

    public function getHint() {
        return $this->options['hint'] ?? '';
    }

    public function getPlaceholder() {
        return $this->options['placeholder'] ?? '';
    }

    public function getMin() {
        return $this->options['min'] ?? null;
    }

    public function getMax() {
        return $this->options['max'] ?? null;
    }

    public function getSelectOptions() {
        return $this->options['options'] ?? [];
    }

    public function shouldShow($formData) {
        $showCondition = $this->options['show'] ?? null;

        if (empty($showCondition)) {
            return true;
        }

        return $this->evaluateShowCondition($showCondition, $formData);
    }

    protected function evaluateShowCondition($condition, $formData) {
        if (preg_match('/^field:(\w+)\s*([!=<>]+)\s*(.+)$/', $condition, $matches)) {
            $targetField = $matches[1];
            $operator = $matches[2];
            $expectedValue = $matches[3];
            $actualValue = $this->getFieldValue($targetField, $formData);
            return $this->compareValues($actualValue, $operator, $expectedValue);
        }

        if (preg_match('/^field:(\w+)$/', $condition, $matches)) {
            $targetField = $matches[1];
            $actualValue = $this->getFieldValue($targetField, $formData);
            return (bool)$actualValue;
        }

        if (preg_match('/^field:(\w+)\s+in\s+(.+)$/', $condition, $matches)) {
            $targetField = $matches[1];
            $expectedValues = array_map('trim', explode(',', $matches[2]));
            $actualValue = $this->getFieldValue($targetField, $formData);
            return in_array($actualValue, $expectedValues);
        }

        return true;
    }

    protected function getFieldValue($fieldName, $formData) {
        if (isset($formData['settings'][$fieldName])) {
            return $formData['settings'][$fieldName];
        }
        if (isset($formData[$fieldName])) {
            return $formData[$fieldName];
        }
        return null;
    }

    protected function compareValues($actual, $operator, $expected) {
        if ($expected === 'true') $expected = true;
        if ($expected === 'false') $expected = false;
        if (is_numeric($expected)) $expected = (float)$expected;
        if (is_numeric($actual)) $actual = (float)$actual;

        switch ($operator) {
            case '=': case '==': return $actual == $expected;
            case '!=': return $actual != $expected;
            case '>': return $actual > $expected;
            case '<': return $actual < $expected;
            case '>=': return $actual >= $expected;
            case '<=': return $actual <= $expected;
            default: return false;
        }
    }

    public function getConditionalAttributes($formData) {
        $showCondition = $this->options['show'] ?? null;

        if (empty($showCondition)) {
            return '';
        }

        $isVisible = $this->shouldShow($formData);
        $hiddenClass = $isVisible ? '' : 'd-none';

        return " data-conditional=\"true\" data-condition=\"" . htmlspecialchars($showCondition) . "\" class=\"field-conditional {$hiddenClass}\"";
    }

    public function getShowCondition() {
        return $this->options['show'] ?? null;
    }

    public function isConditional() {
        return !empty($this->options['show']);
    }
}