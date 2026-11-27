<?php

/**
* Middleware для проверки доступа к административной панели
*/
class AdminAuthMiddleware extends Middleware {

    /**
    * Основной метод обработки middleware (цепочка Middleware)
    * @return bool
    */
    public function handle(): bool {
        $currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        if (self::isStaticFile($currentUri)) {
            return true;
        }

        $relativeUri = self::stripBasePath($currentUri);
        $normalizedRel = rtrim(str_replace('\\', '/', $relativeUri), '/') . '/';

        if ($normalizedRel === '/admin/login/') {
            return true;
        }

        $isAdminPrefix = ($relativeUri === '/admin' || strpos($normalizedRel, '/admin/') === 0);
        $isAdminRoute = !empty($this->routeParams['admin']);

        if ($isAdminPrefix || $isAdminRoute) {
            return $this->checkAdminAccess();
        }

        return true;
    }

    /**
    * Обратная совместимость со статическим вызовом
    * @param array $routeParams
    * @return bool
    */
    public static function check(array $routeParams = []): bool {
        $instance = new self(null, $routeParams);
        return $instance->handle();
    }

    /**
    * Убирает путь подкаталога BASE_URL из URI запроса
    */
    public static function stripBasePath(string $uri): string {
        $baseUrl = defined('BASE_URL') ? (string)BASE_URL : '';
        if ($baseUrl !== '') {
            $basePath = rtrim((string)(parse_url($baseUrl, PHP_URL_PATH) ?? ''), '/');
            if ($basePath !== '' && ($uri === $basePath || strpos($uri, $basePath . '/') === 0)) {
                $uri = substr($uri, strlen($basePath)) ?: '/';
            }
        }
        return $uri === '' ? '/' : $uri;
    }

    /**
    * Проверка доступа администратора
    * @return bool
    */
    private function checkAdminAccess(): bool {
        $isAjax = self::isAjaxRequest();
        $authRequiredMsg = defined('LANG_CORE_ADMINAUTHMIDDLEWARE_ERROR_AUTH_REQUIRED')
            ? LANG_CORE_ADMINAUTHMIDDLEWARE_ERROR_AUTH_REQUIRED
            : 'Authentication required';
        $accessDeniedMsg = defined('LANG_CORE_ADMINAUTHMIDDLEWARE_ERROR_ACCESS_DENIED')
            ? LANG_CORE_ADMINAUTHMIDDLEWARE_ERROR_ACCESS_DENIED
            : 'Access denied';

        if (!isset($_SESSION['user_id'])) {
            if ($isAjax) {
                $this->jsonError($authRequiredMsg, 401);
            } else {
                $this->redirect(ADMIN_URL . '/login', $authRequiredMsg);
            }
            return false;
        }

        if (empty($_SESSION['is_admin'])) {
            if ($isAjax) {
                $this->jsonError($accessDeniedMsg, 403);
            } else {
                $this->redirect(BASE_URL ?: '/', $accessDeniedMsg);
            }
            return false;
        }

        // Глобальная CSRF-защита всех изменяющих состояние запросов в админ-панели
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            if (class_exists('CsrfToken') && !\CsrfToken::verifyRequest()) {
                $csrfMsg = 'Invalid or expired CSRF security token';
                if ($isAjax || self::expectsJson()) {
                    $this->jsonError($csrfMsg, 403);
                } else {
                    $this->redirect($_SERVER['HTTP_REFERER'] ?? ADMIN_URL, $csrfMsg);
                }
                return false;
            }
        }

        return true;
    }

    private static function isStaticFile(string $uri): bool {
        $staticExtensions = [
            'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'ico', 'svg',
            'woff', 'woff2', 'ttf', 'eot', 'map', 'txt', 'xml'
        ];
        $extension = pathinfo($uri, PATHINFO_EXTENSION);
        return in_array(strtolower($extension), $staticExtensions, true);
    }

    private static function isAjaxRequest(): bool {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private static function expectsJson(): bool {
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        return strpos($accept, 'application/json') !== false || strpos($contentType, 'application/json') !== false;
    }
}