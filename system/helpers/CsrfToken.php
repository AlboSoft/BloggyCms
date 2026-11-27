<?php

/**
* Класс для защиты форм и AJAX-запросов от CSRF-атак
* @package Security
*/
class CsrfToken {

    /**
    * Токены, уже успешно проверенные в рамках текущего HTTP-запроса
    * (чтобы повторная проверка в middleware + форме не отклоняла одноразовый токен)
    */
    private static $verifiedInRequest = [];

    /**
    * Генерирует и сохраняет одноразовый CSRF токен формы в сессии
    */
    public static function generate($formName = 'default') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $token = bin2hex(random_bytes(32));

        if (!isset($_SESSION['csrf_tokens']) || !is_array($_SESSION['csrf_tokens'])) {
            $_SESSION['csrf_tokens'] = [];
        }

        $_SESSION['csrf_tokens'][$formName] = [
            'token' => $token,
            'created_at' => time()
        ];

        self::cleanupOldTokens();

        return $token;
    }

    /**
    * Возвращает сессионный CSRF-токен (действует 1 час, подходит для множественных AJAX-запросов и форм админки)
    */
    public static function getPersistentToken(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $now = time();
        if (!empty($_SESSION['csrf_persistent_token']['token']) &&
            is_string($_SESSION['csrf_persistent_token']['token']) &&
            ($now - (int)($_SESSION['csrf_persistent_token']['created_at'] ?? 0)) < 3600) {
            return $_SESSION['csrf_persistent_token']['token'];
        }

        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_persistent_token'] = [
            'token' => $token,
            'created_at' => $now
        ];
        return $token;
    }

    /**
    * Проверяет CSRF токен конкретной формы (или сессионный токен)
    */
    public static function verify($token, $formName = 'default') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $token = (string)$token;
        if ($token === '') {
            return false;
        }

        if (isset(self::$verifiedInRequest[$token])) {
            return true;
        }

        if (isset($_SESSION['csrf_tokens'][$formName])) {
            $storedToken = $_SESSION['csrf_tokens'][$formName];
            if (time() - (int)($storedToken['created_at'] ?? 0) <= 3600 &&
                is_string($storedToken['token'] ?? null) &&
                hash_equals($storedToken['token'], $token)) {
                unset($_SESSION['csrf_tokens'][$formName]);
                self::$verifiedInRequest[$token] = true;
                return true;
            }
        }

        if (!empty($_SESSION['csrf_persistent_token']['token']) &&
            (time() - (int)($_SESSION['csrf_persistent_token']['created_at'] ?? 0)) <= 3600 &&
            hash_equals((string)$_SESSION['csrf_persistent_token']['token'], $token)) {
            self::$verifiedInRequest[$token] = true;
            return true;
        }

        return false;
    }

    /**
    * Универсальная проверка CSRF-токена для текущего POST/AJAX запроса
    * Принимает токен из $_POST['csrf_token'], заголовка X-CSRF-Token или любого зарегистрированного токена формы
    */
    public static function verifyRequest(?string $formName = null): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $candidate = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_SERVER['HTTP_X_XSRF_TOKEN']
            ?? '';

        if (!is_string($candidate) || $candidate === '') {
            $rawInput = @file_get_contents('php://input');
            if (is_string($rawInput) && $rawInput !== '' && ($rawInput[0] === '{')) {
                $json = json_decode($rawInput, true);
                if (is_array($json) && !empty($json['csrf_token']) && is_string($json['csrf_token'])) {
                    $candidate = $json['csrf_token'];
                }
            }
        }

        if (!is_string($candidate) || $candidate === '') {
            return false;
        }

        if (isset(self::$verifiedInRequest[$candidate])) {
            return true;
        }

        if ($formName !== null && self::verify($candidate, $formName)) {
            return true;
        }

        if (!empty($_SESSION['csrf_persistent_token']['token']) &&
            (time() - (int)($_SESSION['csrf_persistent_token']['created_at'] ?? 0)) <= 3600 &&
            hash_equals((string)$_SESSION['csrf_persistent_token']['token'], $candidate)) {
            self::$verifiedInRequest[$candidate] = true;
            return true;
        }

        if (!empty($_SESSION['csrf_tokens']) && is_array($_SESSION['csrf_tokens'])) {
            foreach ($_SESSION['csrf_tokens'] as $name => $tokenData) {
                if (time() - (int)($tokenData['created_at'] ?? 0) <= 3600 &&
                    is_string($tokenData['token'] ?? null) &&
                    hash_equals($tokenData['token'], $candidate)) {
                    unset($_SESSION['csrf_tokens'][$name]);
                    self::$verifiedInRequest[$candidate] = true;
                    return true;
                }
            }
        }

        return false;
    }

    private static function cleanupOldTokens() {
        if (!isset($_SESSION['csrf_tokens']) || !is_array($_SESSION['csrf_tokens'])) {
            return;
        }

        foreach ($_SESSION['csrf_tokens'] as $formName => $tokenData) {
            if (time() - (int)($tokenData['created_at'] ?? 0) > 3600) {
                unset($_SESSION['csrf_tokens'][$formName]);
            }
        }
    }

    public static function field($formName = 'default') {
        $token = self::generate($formName);
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}