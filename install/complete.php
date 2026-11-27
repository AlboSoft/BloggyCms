<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json; charset=UTF-8');

$lang = ($_SESSION['install_lang'] ?? 'ru') === 'en' ? 'en' : 'ru';

if (empty($_SESSION['install_complete'])) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => $lang === 'ru' ? 'Установка не завершена' : 'Installation is not complete'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !install_verify_csrf()) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => $lang === 'ru' ? 'Недействительный токен безопасности' : 'Invalid security token'
    ]);
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

if ($action === 'remove_install') {
    try {
        $folder = __DIR__;
        $htaccess = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order Deny,Allow\n    Deny from all\n</IfModule>\n";
        @file_put_contents($folder . '/.htaccess', $htaccess);

        $newName = dirname($folder) . '/install_removed_' . bin2hex(random_bytes(8));
        if (@rename($folder, $newName)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => $lang === 'ru' ? 'Не удалось переименовать папку' : 'Failed to rename install folder'
            ]);
        }
    } catch (Throwable $e) {
        echo json_encode([
            'success' => false,
            'message' => $lang === 'ru' ? 'Ошибка удаления папки установки' : 'Error removing install folder'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => $lang === 'ru' ? 'Неизвестное действие' : 'Unknown action'
    ]);
}