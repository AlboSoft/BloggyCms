<?php

class FieldFactory {

    public static function create($type, $name, $options = []) {
        $className = 'Field' . ucfirst($type);
        if (class_exists($className)) {
            return new $className($name, $options);
        }
        throw new Exception("Поле {$type} не существует");
    }

    public static function string($name, $options = []) {
        $defaults = [
            'storage' => 'field',
            'db_field' => $name
        ];
        $options = array_merge($defaults, $options);
        return self::create('string', $name, $options);
    }

    public static function number($name, $options = []) {
        $defaults = [
            'storage' => 'field',
            'db_field' => $name
        ];
        $options = array_merge($defaults, $options);
        return self::create('number', $name, $options);
    }

    public static function textarea($name, $options = []) {
        $defaults = [
            'storage' => 'field',
            'db_field' => $name
        ];
        $options = array_merge($defaults, $options);
        return self::create('textarea', $name, $options);
    }

    public static function select($name, $options = []) {
        $defaults = [
            'storage' => 'field',
            'db_field' => $name
        ];
        $options = array_merge($defaults, $options);
        return self::create('select', $name, $options);
    }

    public static function checkbox($name, $options = []) {
        $defaults = [
            'storage' => 'field',
            'db_field' => $name
        ];
        $options = array_merge($defaults, $options);
        return self::create('checkbox', $name, $options);
    }

    public static function image($name, $options = []) {
        $defaults = [
            'storage' => 'field',
            'db_field' => $name,
            'upload_path' => 'uploads/images/'
        ];
        $options = array_merge($defaults, $options);
        return self::create('image', $name, $options);
    }

    public static function color($name, $options = []) {
        $defaults = [
            'storage' => 'json',
            'json_key' => $name
        ];
        $options = array_merge($defaults, $options);
        return self::create('color', $name, $options);
    }

    public static function date($name, $options = []) {
        $defaults = [
            'storage' => 'field',
            'db_field' => $name
        ];
        $options = array_merge($defaults, $options);
        return self::create('date', $name, $options);
    }

    public static function repeater($name, $options = []) {
        $defaults = [
            'storage' => 'json',
            'json_key' => $name
        ];
        $options = array_merge($defaults, $options);
        return self::create('repeater', $name, $options);
    }

    public static function alert($name, $options = []) {
        $defaults = [
            'storage' => null
        ];
        $options = array_merge($defaults, $options);
        return self::create('alert', $name, $options);
    }

    public static function blockImage($name, $options = []) {
        $defaults = [
            'storage' => 'field',
            'db_field' => $name,
            'upload_path' => 'uploads/images/'
        ];
        $options = array_merge($defaults, $options);
        return self::create('blockimage', $name, $options);
    }

    public static function icon($name, $options = []) {
        $defaults = [
            'storage' => 'json',
            'json_key' => $name
        ];
        $options = array_merge($defaults, $options);
        return self::create('icon', $name, $options);
    }

    public static function createWithCondition($type, $name, $showCondition, $options = []) {
        $options['show'] = $showCondition;
        return self::create($type, $name, $options);
    }

}