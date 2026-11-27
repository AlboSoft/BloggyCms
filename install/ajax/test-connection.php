<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__) . '/helpers.php';

header('Content-Type: application/json; charset=UTF-8');

install_enforce_lock(false, true);

$lang = ($_SESSION['install_lang'] ?? 'ru') === 'en' ? 'en' : 'ru';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !install_verify_csrf()) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => $lang === 'ru' ? 'Недействительный токен безопасности' : 'Invalid security token'
    ]);
    exit;
}

if (empty($_SESSION['license_accepted']) || (int)($_SESSION['install_step'] ?? 0) < 2) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => $lang === 'ru' ? 'Сессия установки неактивна' : 'Installation session is not active'
    ]);
    exit;
}

$host = trim((string)($_POST['db_host'] ?? ''));
$port = (int)($_POST['db_port'] ?? 3306);
$user = trim((string)($_POST['db_user'] ?? ''));
$pass = (string)($_POST['db_pass'] ?? '');

if ($host === '' || !preg_match('/^[a-zA-Z0-9._:-]{1,253}$/', $host) || strpos($host, ';') !== false) {
    echo json_encode([
        'success' => false,
        'message' => $lang === 'ru' ? 'Некорректный хост базы данных' : 'Invalid database host'
    ]);
    exit;
}

if ($port < 1 || $port > 65535) {
    echo json_encode([
        'success' => false,
        'message' => $lang === 'ru' ? 'Некорректный порт (1–65535)' : 'Invalid port (1–65535)'
    ]);
    exit;
}

try {
    $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3
    ]);
    $pdo = null;

    echo json_encode([
        'success' => true,
        'message' => $lang === 'ru' ? 'Подключение успешно' : 'Connection successful'
    ]);
} catch (PDOException $e) {
    error_log('[Installer test-connection] ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $lang === 'ru'
            ? 'Не удалось подключиться к серверу MySQL. Проверьте хост, порт, логин и пароль.'
            : 'Could not connect to MySQL server. Check host, port, username and password.'
    ]);
}