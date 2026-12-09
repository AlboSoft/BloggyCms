<?php

class Event {

    private static $listeners = [];

    private static $pendingListeners = [];

    private static $initialized = false;

    public static function listen($event, $callback, $priority = 10, $acceptedArgs = 1) {
        if (!self::$initialized) {
            self::$pendingListeners[] = [
                'event' => $event,
                'callback' => $callback,
                'priority' => $priority,
                'acceptedArgs' => $acceptedArgs
            ];
            return;
        }

        $id = self::getListenerId($callback);
        self::$listeners[$event][$priority][$id] = [
            'callback' => $callback,
            'acceptedArgs' => $acceptedArgs
        ];
    }

    public static function trigger($event, $args = []) {
        if (!self::$initialized) {
            self::initialize();
        }

        if (!isset(self::$listeners[$event])) {
            return null;
        }

        krsort(self::$listeners[$event]);

        $result = null;

        foreach (self::$listeners[$event] as $priority => $listeners) {
            foreach ($listeners as $id => $listener) {
                $callback = $listener['callback'];
                $acceptedArgs = $listener['acceptedArgs'];

                $expectsRef = self::firstParamByRef($callback);
                $callbackArgs = [];
                if (is_array($args) && $acceptedArgs > 0) {
                    if ($acceptedArgs === 1 && self::isAssoc($args)) {
                        $callbackArgs = $expectsRef ? [&$args] : [$args];
                    } else {
                        $callbackArgs = array_slice(array_values($args), 0, $acceptedArgs);
                    }
                } elseif (!is_array($args) && $acceptedArgs > 0) {
                    $callbackArgs = $expectsRef ? [&$args] : [$args];
                }

                $callbackResult = call_user_func_array($callback, $callbackArgs);

                if ($callbackResult !== null) {
                    $result = $callbackResult;
                }
            }
        }

        return $result;
    }

    public static function filter($event, $value, $args = []) {
        if (!self::$initialized) {
            self::initialize();
        }

        if (!isset(self::$listeners[$event])) {
            return $value;
        }

        krsort(self::$listeners[$event]);

        $result = $value;

        foreach (self::$listeners[$event] as $priority => $listeners) {
            foreach ($listeners as $listener) {
                $callback = $listener['callback'];
                $acceptedArgs = $listener['acceptedArgs'];

                $callbackArgs = [$result];
                if (is_array($args) && $acceptedArgs > 1) {
                    if ($acceptedArgs === 2 && self::isAssoc($args)) {
                        $callbackArgs[] = $args;
                    } else {
                        $additionalArgs = array_slice(array_values($args), 0, $acceptedArgs - 1);
                        $callbackArgs = array_merge($callbackArgs, $additionalArgs);
                    }
                }

                $callbackResult = call_user_func_array($callback, $callbackArgs);

                if ($callbackResult !== null) {
                    $result = $callbackResult;
                }
            }
        }

        return $result;
    }

    public static function unlisten($event, $callback, $priority = 10) {
        $id = self::getListenerId($callback);
        if (isset(self::$listeners[$event][$priority][$id])) {
            unset(self::$listeners[$event][$priority][$id]);
            return true;
        }
        return false;
    }

    public static function hasListeners($event) {
        return isset(self::$listeners[$event]) && !empty(self::$listeners[$event]);
    }

    public static function initialize() {
        if (self::$initialized) {
            return;
        }

        foreach (self::$pendingListeners as $listener) {
            self::listen(
                $listener['event'],
                $listener['callback'],
                $listener['priority'],
                $listener['acceptedArgs']
            );
        }

        self::$pendingListeners = [];
        self::$initialized = true;
    }

    private static function getListenerId($callback) {
        if (is_string($callback)) {
            return $callback;
        }

        if (is_array($callback)) {
            return spl_object_hash($callback[0]) . '::' . $callback[1];
        }

        if (is_object($callback) || ($callback instanceof Closure)) {
            return spl_object_hash($callback);
        }

        return uniqid();
    }

    public static function reset() {
        self::$listeners = [];
        self::$pendingListeners = [];
        self::$initialized = false;
    }

    private static function firstParamByRef($callback): bool {
        try {
            if ($callback instanceof Closure || is_string($callback)) {
                $ref = new ReflectionFunction($callback);
            } elseif (is_array($callback) && count($callback) === 2) {
                $ref = new ReflectionMethod($callback[0], $callback[1]);
            } elseif (is_object($callback) && method_exists($callback, '__invoke')) {
                $ref = new ReflectionMethod($callback, '__invoke');
            } else {
                return false;
            }
            $params = $ref->getParameters();
            return isset($params[0]) && $params[0]->isPassedByReference();
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function isAssoc(array $arr) {
        if ($arr === []) {
            return false;
        }
        return array_keys($arr) !== range(0, count($arr) - 1);
    }
}