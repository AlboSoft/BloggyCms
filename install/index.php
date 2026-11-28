<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BLOGGY_INSTALLER', true);
require_once __DIR__ . '/helpers.php';

if (isset($_GET['lang']) && in_array($_GET['lang'], ['ru', 'en'], true)) {
    install_enforce_lock(true);
    $_SESSION['install_lang'] = $_GET['lang'];
    $redirectUrl = strtok($_SERVER['REQUEST_URI'], '?');
    header('Location: ' . $redirectUrl);
    exit;
}

install_enforce_lock(true);

$_SESSION['install_in_progress'] = true;
unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['is_admin'], $_SESSION['user_avatar']);

if (isset($_GET['restart'])) {
    $_SESSION['install_step'] = 0;
    unset($_SESSION['db_connected'], $_SESSION['db_config'], $_SESSION['site_config']);
    header('Location: index.php');
    exit;
}

if (isset($_GET['back'])) {
    $targetStep = (int)$_GET['back'];
    if ($targetStep >= 1 && $targetStep < (int)($_SESSION['install_step'] ?? 1) && empty($_SESSION['install_complete'])) {
        if ($targetStep === 2) {
            unset($_SESSION['db_connected']);
        }
        $_SESSION['install_step'] = $targetStep;
    }
    header('Location: index.php');
    exit;
}

ob_start();

if (!isset($_SESSION['install_step'])) {
    $_SESSION['install_step'] = 0;
}

$step = (int)$_SESSION['install_step'];

if ($step === 0) {
    include __DIR__ . '/step0.php';
    exit;
}

$allowedSteps = [1, 2, 3, 4];
if (!in_array($step, $allowedSteps, true)) {
    $step = 1;
    $_SESSION['install_step'] = 1;
}
$stepFile = __DIR__ . "/step{$step}.php";

include __DIR__ . '/templates/layout.php';