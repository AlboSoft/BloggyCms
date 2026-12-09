<?php

class FieldTextarea extends Field {

    public function render($currentValue = null) {
        $value = $currentValue !== null ? $currentValue : $this->options['default'];

        $attributes = $this->getAttributes();

        $rows = isset($this->options['rows']) ? " rows=\"{$this->options['rows']}\"" : ' rows="3"';

        $fieldHtml = "<textarea{$attributes}{$rows}>" . htmlspecialchars($value) . "</textarea>";

        return $this->renderFieldGroup($fieldHtml);
    }
}