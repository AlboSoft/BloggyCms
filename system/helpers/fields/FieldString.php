<?php

class FieldString extends Field {

    public function render($currentValue = null) {
        $value = $currentValue !== null ? $currentValue : $this->options['default'];

        $attributes = $this->getAttributes();

        $fieldHtml = "<input type=\"text\" value=\"" . htmlspecialchars($value) . "\"{$attributes}>";

        return $this->renderFieldGroup($fieldHtml);
    }
}