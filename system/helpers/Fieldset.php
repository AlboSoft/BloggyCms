<?php

class Fieldset {

    private $title;

    private $icon;

    private $columns;

    private $fields;

    public function __construct($title, $options = []) {
        $this->title = $title;
        $this->icon = $options['icon'] ?? '';
        $this->columns = $options['columns'] ?? '6';
        $this->fields = $options['fields'] ?? [];
    }

    public function addField($field) {
        $this->fields[] = $field;
        return $this;
    }

    public function getFields(): array {
        return is_array($this->fields) ? $this->fields : [];
    }

    public function render($currentSettings) {
        $formData = ['settings' => $currentSettings];

        ob_start();
        ?>
        <div class="settings-group mb-4" data-fieldset-name="<?= htmlspecialchars($this->title) ?>">
            <h6 class="settings-group-title bg-light p-3 rounded">
                <?php if ($this->icon) { ?>
                    <i class="<?= $this->icon ?> me-2"></i>
                <?php } ?>
                <?= $this->title ?>
            </h6>
            <div class="p-3">
                <div class="row">
                    <?php 
                    $groupedFields = $this->groupFieldsByDependency($formData);

                    foreach ($groupedFields as $fieldOrGroup) {
                        if (is_array($fieldOrGroup)) {
                            echo $this->renderDependentGroup($fieldOrGroup, $formData);
                        } else {
                            $field = $fieldOrGroup;
                            echo $this->renderSingleField($field, $formData);
                        }
                    }
                    ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function groupFieldsByDependency($formData) {
        $independentFields = [];
        $dependentFields = [];
        $dependencyMap = [];

        foreach ($this->fields as $field) {
            if (method_exists($field, 'isConditional') && $field->isConditional()) {
                $parentField = $this->getParentFieldName($field);
                if ($parentField) {
                    $dependentFields[$parentField][] = $field;
                    $dependencyMap[$parentField] = true;
                } else {
                    $independentFields[] = $field;
                }
            } else {
                $independentFields[] = $field;
            }
        }

        $fieldOrder = [];
        foreach ($this->fields as $index => $field) {
            if (method_exists($field, 'getName')) {
                $fieldOrder[$field->getName()] = $index;
            }
        }

        $independentNames = [];
        foreach ($independentFields as $field) {
            $independentNames[$field->getName()] = true;
        }

        $resolvedDependencies = [];
        foreach ($dependentFields as $parentName => $fields) {
            $rootName = $parentName;
            $guard = 0;

            while (!isset($independentNames[$rootName]) && $guard < 10) {
                $parentCondition = null;
                foreach ($this->fields as $field) {
                    if (method_exists($field, 'getName') && $field->getName() === $rootName) {
                        $parentCondition = method_exists($field, 'getShowCondition') ? $field->getShowCondition() : null;
                        break;
                    }
                }

                if (empty($parentCondition) || !preg_match('/^field:(\w+)/', (string)$parentCondition, $matches)) {
                    break;
                }

                $rootName = $matches[1];
                $guard++;
            }

            if (!isset($independentNames[$rootName])) {
                $rootName = $parentName;
            }

            if (!isset($resolvedDependencies[$rootName])) {
                $resolvedDependencies[$rootName] = [];
            }

            $resolvedDependencies[$rootName] = array_merge($resolvedDependencies[$rootName], $fields);
        }

        foreach ($resolvedDependencies as $parentName => $fields) {
            usort($fields, function ($a, $b) use ($fieldOrder) {
                $aIndex = $fieldOrder[$a->getName()] ?? PHP_INT_MAX;
                $bIndex = $fieldOrder[$b->getName()] ?? PHP_INT_MAX;
                return $aIndex <=> $bIndex;
            });
            $resolvedDependencies[$parentName] = $fields;
        }

        $result = [];
        foreach ($independentFields as $field) {
            $result[] = $field;
            $fieldName = $field->getName();

            if (isset($resolvedDependencies[$fieldName])) {
                $result[] = $resolvedDependencies[$fieldName];
            }
        }

        return $result;
    }

    private function getParentFieldName($field) {
        if (!method_exists($field, 'getShowCondition')) {
            return null;
        }

        $condition = $field->getShowCondition();
        if (preg_match('/^field:(\w+)/', $condition, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private function renderDependentGroup($dependentFields, $formData) {
        ob_start();
        ?>
        <div class="col-12 dependent-group-container mb-3">
            <div class="dependent-group">
                <div class="row">
                    <?php foreach ($dependentFields as $field) { ?>
                        <?php 
                        $conditionalAttrs = '';
                        if (method_exists($field, 'isConditional') && $field->isConditional()) {
                            $shouldShow = $field->shouldShow($formData);
                            $hiddenClass = $shouldShow ? '' : 'd-none';
                            $conditionalAttrs = " data-conditional=\"true\" data-condition=\"" . htmlspecialchars($field->getShowCondition()) . "\" class=\"field-conditional {$hiddenClass}\"";
                        }

                        $colClass = $this->getFieldColumnClass($field);
                        ?>
                        
                        <div class="<?= $colClass ?>"<?= $conditionalAttrs ?>>
                            <?= $field->render($formData['settings'][$field->getName()] ?? null) ?>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function renderSingleField($field, $formData) {
        $conditionalAttrs = '';
        if (method_exists($field, 'isConditional') && $field->isConditional()) {
            $shouldShow = $field->shouldShow($formData);
            $hiddenClass = $shouldShow ? '' : 'd-none';
            $conditionalAttrs = " data-conditional=\"true\" data-condition=\"" . htmlspecialchars($field->getShowCondition()) . "\" class=\"field-conditional {$hiddenClass}\"";
        }

        $colClass = $this->getFieldColumnClass($field);

        ob_start();
        ?>
        <div class="<?= $colClass ?>"<?= $conditionalAttrs ?>>
            <?= $field->render($formData['settings'][$field->getName()] ?? null) ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function getFieldColumnClass($field) {

        if ($this->columns === 'custom') {
            $options = method_exists($field, 'getOptions') ? $field->getOptions() : [];

            if (isset($options['column'])) {
                return "col-md-{$options['column']}";
            }

            return "col-md-12";
        }

        if ($this->shouldFieldTakeFullWidth($field)) {
            return 'col-12';
        }

        return "col-md-{$this->columns}";
    }

    private function shouldFieldTakeFullWidth($field) {
        if (method_exists($field, 'getOptions')) {
            $options = $field->getOptions();
            if (isset($options['full_width']) && $options['full_width'] === true) {
                return true;
            }
        }

        if ($field instanceof FieldAlert) {
            return true;
        }

        if (method_exists($field, 'isConditional') && $field->isConditional()) {
            $options = $field->getOptions();
            if (isset($options['full_width']) && $options['full_width'] === true) {
                return true;
            }
        }

        return false;
    }

    public function getConditionalFields() {
        $conditionalFields = [];
        foreach ($this->fields as $field) {
            if (method_exists($field, 'isConditional') && $field->isConditional()) {
                $conditionalFields[] = $field;
            }
        }
        return $conditionalFields;
    }
}