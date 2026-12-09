<?php

class FieldShortcodes {

    private $db;

    private $fieldModel;

    private $fieldManager;

    private static $instance = null;

    public static function getInstance($db = null) {
        if (self::$instance === null && $db) {
            self::$instance = new self($db);
        }
        return self::$instance;
    }

    private function __construct($db) {
        $this->db = $db;
        $this->fieldModel = new FieldModel($db);
        $this->fieldManager = new FieldManager($db);
    }

    public function process($content, $entityType, $entityId) {

        $pattern = '/\{(\w+)\}/';

        $content = preg_replace_callback($pattern, function($matches) use ($entityType, $entityId) {
            $fieldName = $matches[1];
            return $this->getFieldValue($fieldName, $entityType, $entityId);
        }, $content);

        $pairedPattern = '/\{(\w+)\}(.*?)\{\/\1\}/s';

        $content = preg_replace_callback($pairedPattern, function($matches) use ($entityType, $entityId) {
            $fieldName = $matches[1];
            $innerContent = $matches[2];
            return $this->processPairedShortcode($fieldName, $innerContent, $entityType, $entityId);
        }, $content);

        return $content;
    }

    private function getFieldValue($fieldName, $entityType, $entityId) {
        $value = $this->fieldModel->getFieldValue($entityType, $entityId, $fieldName);

        if ($value === null) {
            return '';
        }

        $field = $this->fieldModel->getFieldBySystemName($fieldName, $entityType);

        if ($field) {
            return $this->fieldManager->renderFieldDisplay(
                $field['type'],
                $value,
                json_decode($field['config'] ?? '{}', true),
                $entityType,
                $entityId
            );
        }

        return htmlspecialchars($value);
    }

    private function processPairedShortcode($fieldName, $template, $entityType, $entityId) {
        $value = $this->fieldModel->getFieldValue($entityType, $entityId, $fieldName);

        if ($value === null || empty($value)) {
            return '';
        }

        $field = $this->fieldModel->getFieldBySystemName($fieldName, $entityType);

        if (!$field) {
            return '';
        }

        switch ($field['type']) {
            case 'select':
            case 'multiselect':
                return $this->processSelectShortcode($field, $value, $template);

            case 'repeater':
                return $this->processRepeaterShortcode($value, $template);

            case 'gallery':
                return $this->processGalleryShortcode($value, $template);

            default:

                return $this->getFieldValue($fieldName, $entityType, $entityId);
        }
    }

    private function processSelectShortcode($field, $value, $template) {
        $config = json_decode($field['config'] ?? '{}', true);
        $options = $config['options'] ?? [];

        if ($field['type'] === 'multiselect') {
            $selectedValues = json_decode($value, true) ?? [];
            $result = '';
            foreach ($selectedValues as $val) {
                $label = $options[$val] ?? $val;
                $result .= str_replace('{value}', htmlspecialchars($label), $template);
            }
            return $result;
        } else {
            $label = $options[$value] ?? $value;
            return str_replace('{value}', htmlspecialchars($label), $template);
        }
    }

    private function processRepeaterShortcode($value, $template) {
        $repeaterData = json_decode($value, true) ?? [];
        $result = '';

        foreach ($repeaterData as $index => $item) {
            $processedItem = $template;

            $processedItem = preg_replace_callback('/\{(\w+\.\w+)\}/', function($matches) use ($item) {
                $fieldPath = $matches[1];
                list($fieldName, $subField) = explode('.', $fieldPath, 2);
                return htmlspecialchars($item[$subField] ?? '');
            }, $processedItem);

            $processedItem = str_replace('{index}', $index + 1, $processedItem);

            $result .= $processedItem;
        }

        return $result;
    }

    private function processGalleryShortcode($value, $template) {
        $images = json_decode($value, true) ?? [];
        $result = '';

        foreach ($images as $index => $image) {
            $processed = $template;
            $processed = str_replace('{url}', htmlspecialchars($image['url'] ?? ''), $processed);
            $processed = str_replace('{alt}', htmlspecialchars($image['alt'] ?? ''), $processed);
            $processed = str_replace('{caption}', htmlspecialchars($image['caption'] ?? ''), $processed);
            $processed = str_replace('{index}', $index + 1, $processed);
            $result .= $processed;
        }

        return $result;
    }

    public function getAllFields($entityType, $entityId) {
        $fields = $this->fieldModel->getActiveByEntityType($entityType);
        $result = [];

        foreach ($fields as $field) {
            $value = $this->fieldModel->getFieldValue($entityType, $entityId, $field['system_name']);

            $displayValue = $this->fieldManager->renderFieldDisplay(
                $field['type'],
                $value,
                json_decode($field['config'] ?? '{}', true),
                $entityType,
                $entityId
            );

            $result[$field['system_name']] = [
                'value' => $value,
                'display' => $displayValue,
                'name' => $field['name'],
                'type' => $field['type'],
                'config' => json_decode($field['config'] ?? '{}', true)
            ];
        }

        return $result;
    }
}