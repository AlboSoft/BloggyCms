<?php

class FieldDate extends Field {

    public function render($currentValue = null) {
        $value = $currentValue !== null ? $currentValue : $this->options['default'];

        $fieldHtml = "<input type=\"date\" 
                   value=\"" . htmlspecialchars($value) . "\" 
                   name=\"settings[{$this->name}]\" 
                   class=\"form-control\">";

        return $this->renderFieldGroup($fieldHtml);
    }
}