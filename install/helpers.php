<?php

/**
* Выводит SVG иконку из спрайта
*/
function install_icon($set, $icon, $size = null, $color = null, $class = null) {

    $iconsPath = '../templates/default/admin/icons/' . $set . '.svg';
    
    $attrs = [];
    
    $baseClass = 'icon icon-' . $icon;
    $attrs['class'] = $class ? $baseClass . ' ' . $class : $baseClass;
    
    if ($size) {
        $parts = explode(' ', $size);
        $attrs['width'] = $parts[0];
        $attrs['height'] = isset($parts[1]) ? $parts[1] : $parts[0];
    }
    
    if ($color) {
        $attrs['style'] = 'fill: ' . $color . ';';
    } else {
        $attrs['style'] = 'fill: currentColor;';
    }
    
    $attrsString = '';
    foreach ($attrs as $name => $value) {
        $attrsString .= ' ' . $name . '="' . htmlspecialchars($value) . '"';
    }
    
    return sprintf(
        '<svg%s><use href="%s#%s"/></svg>',
        $attrsString,
        $iconsPath,
        htmlspecialchars($icon)
    );
}

function icon($set, $icon, $size = null, $color = null, $class = null) {
    return install_icon($set, $icon, $size, $color, $class);
}

/**
* Проверяет, заблокирован ли установщик (install.lock или готовые конфиги)
*/
function install_is_locked(): bool {
    $root = dirname(__DIR__);
    if (file_exists($root . '/system/config/install.lock')) {
        return true;
    }
    if (file_exists($root . '/system/config/config.php') &&
        file_exists($root . '/system/config/database.php') &&
        empty($_SESSION['install_in_progress'])) {
        return true;
    }
    return false;
}

/**
* Блокирует доступ к установщику после завершения установки
*/
function install_enforce_lock(bool $allowFinalStepView = false, bool $jsonResponse = false): void {
    if (!install_is_locked()) {
        return;
    }
    if ($allowFinalStepView &&
        !empty($_SESSION['install_complete']) &&
        (int)($_SESSION['install_step'] ?? 0) === 4 &&
        $_SERVER['REQUEST_METHOD'] === 'GET' &&
        !isset($_GET['restart'])) {
        return;
    }
    http_response_code(403);
    $lang = ($_SESSION['install_lang'] ?? 'ru') === 'en' ? 'en' : 'ru';
    $title = $lang === 'ru' ? 'BloggyCMS уже установлена' : 'BloggyCMS is already installed';
    $msg = $lang === 'ru'
        ? 'Повторный запуск установщика заблокирован. Удалите папку /install через админ-панель или удалите файл system/config/install.lock вручную, если требуется переустановка.'
        : 'Re-running the installer is locked. Remove the /install folder from the admin panel, or delete system/config/install.lock manually if you intend to reinstall.';
    $btnSite = $lang === 'ru' ? 'Перейти на сайт' : 'Go to Site';
    $btnAdmin = $lang === 'ru' ? 'В админ-панель' : 'Admin Panel';
    if ($jsonResponse) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => $msg]);
    } else {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="' . $lang . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>'
            . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f5f7fb;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#1e293b;padding:24px}'
            . '.card{max-width:480px;background:#fff;border-radius:16px;padding:32px;box-shadow:0 10px 30px rgba(15,23,42,.08);text-align:center}'
            . 'h1{font-size:20px;margin:0 0 12px}p{font-size:14px;line-height:1.6;color:#64748b;margin:0 0 24px}'
            . '.btns{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}'
            . 'a.btn{padding:10px 18px;border-radius:8px;text-decoration:none;font-size:14px;font-weight:500}'
            . 'a.primary{background:#2563eb;color:#fff}a.secondary{background:#e2e8f0;color:#1e293b}</style></head>'
            . '<body><div class="card"><h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>'
            . '<p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<div class="btns"><a class="btn secondary" href="../">' . htmlspecialchars($btnSite, ENT_QUOTES, 'UTF-8') . '</a>'
            . '<a class="btn primary" href="../admin">' . htmlspecialchars($btnAdmin, ENT_QUOTES, 'UTF-8') . '</a></div></div></body></html>';
    }
    exit;
}

/**
* Запрещает прямой HTTP-вызов шаговых файлов в обход install/index.php
*/
function install_require_entrypoint(): void {
    if (!defined('BLOGGY_INSTALLER')) {
        http_response_code(403);
        exit('Direct access denied');
    }
}

/**
* Возвращает/создаёт CSRF-токен установщика
*/
function install_csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['install_csrf_token'])) {
        $_SESSION['install_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['install_csrf_token'];
}

function install_csrf_field(): string {
    return '<input type="hidden" name="install_csrf" value="' . htmlspecialchars(install_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function install_verify_csrf(): bool {
    $expected = $_SESSION['install_csrf_token'] ?? '';
    $provided = $_POST['install_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($expected) && $expected !== '' && is_string($provided) && hash_equals($expected, $provided);
}