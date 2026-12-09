<?php

class FieldNumber extends Field {

    public function render($currentValue = null) {
        $value = $currentValue !== null ? $currentValue : $this->options['default'];

        $attributes = $this->getAttributes();

        $min = isset($this->options['min']) ? " min=\"{$this->options['min']}\"" : '';
        $max = isset($this->options['max']) ? " max=\"{$this->options['max']}\"" : '';

        $fieldHtml = "<input type=\"number\" value=\"" . htmlspecialchars($value) . "\"{$attributes}{$min}{$max}>";

        return $this->renderFieldGroup($fieldHtml);
    }
}