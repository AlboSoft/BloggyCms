<?php

namespace auth\actions;

/**
* Действие для авторизации администратора с расширенной безопасностью
*/
class AdminLogin extends AuthAction {

    private $loginAttemptModel;

    public function __construct($db, $params = []) {
        parent::__construct($db, $params);
        $this->loginAttemptModel = new \LoginAttemptModel($db);
    }

    public function execute() {
        if ($this->loginAttemptModel->isBlocked()) {
            $this->showBlockedPage();
            return;
        }

        $authSettings = $this->getAuthSettings();
        $showQA = !empty($authSettings['show_qa']) && $authSettings['show_qa'] !== '0';
        $qaParam = $authSettings['qa_param'] ?? 'opt2';
        $wordsArray = $authSettings['words_array'] ?? [];
        $maxAttempts = (int)($authSettings['count_auth'] ?? 3);
        $blockTime = (int)($authSettings['count_time'] ?? 20);

        $attemptsInfo = $this->loginAttemptModel->getAttemptsInfo();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!\CsrfToken::verify($token, 'admin_login')) {
                $_SESSION['admin_login_attempt_failed'] = true;
                $this->showBlockedPage();
                return;
            }

            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $newAttempts = $this->loginAttemptModel->incrementAttempt(null, $maxAttempts, $blockTime);

            if ($newAttempts['is_blocked']) {
                $this->showBlockedPage();
                return;
            }

            $shouldShowQA = $this->shouldShowQuestions($showQA, $qaParam, $username);

            if ($shouldShowQA) {
                $expectedAnswer = $_SESSION['admin_login_expected_answer'] ?? null;
                $userAnswer = trim((string)($_POST['qa_answer'] ?? ''));

                if ($userAnswer === '' || $expectedAnswer === null) {
                    $questionText = $this->issueSessionQuestion($wordsArray);
                    $this->render('admin/login', [
                        'username' => $username,
                        'showQuestion' => true,
                        'question' => $questionText,
                        'authSettings' => $authSettings,
                        'currentAttempts' => $newAttempts['attempts'],
                        'maxAttempts' => $maxAttempts,
                        'error' => LANG_ACTION_AUTH_ADMINLOGIN_ANSWER_REQUIRED
                    ]);
                    return;
                }

                $normalizedExpected = mb_strtolower(trim((string)$expectedAnswer), 'UTF-8');
                $normalizedUser = mb_strtolower($userAnswer, 'UTF-8');
                unset($_SESSION['admin_login_expected_answer']);

                if (!hash_equals($normalizedExpected, $normalizedUser)) {
                    $questionText = $this->issueSessionQuestion($wordsArray);
                    $this->render('admin/login', [
                        'username' => $username,
                        'showQuestion' => true,
                        'question' => $questionText,
                        'authSettings' => $authSettings,
                        'currentAttempts' => $newAttempts['attempts'],
                        'maxAttempts' => $maxAttempts,
                        'error' => LANG_ACTION_AUTH_ADMINLOGIN_INVALID_ANSWER
                    ]);
                    return;
                }
            }

            $this->processAdminLogin($username, $password, $authSettings, $newAttempts['attempts']);
            return;
        }

        $shouldShowQA = $this->shouldShowQuestions($showQA, $qaParam, '');

        if ($shouldShowQA) {
            $questionText = $this->issueSessionQuestion($wordsArray);
            $this->render('admin/login', [
                'showQuestion' => true,
                'question' => $questionText,
                'authSettings' => $authSettings,
                'currentAttempts' => $attemptsInfo['attempts'],
                'maxAttempts' => $maxAttempts
            ]);
        } else {
            unset($_SESSION['admin_login_expected_answer']);
            $this->render('admin/login', [
                'showQuestion' => false,
                'authSettings' => $authSettings,
                'currentAttempts' => $attemptsInfo['attempts'],
                'maxAttempts' => $maxAttempts
            ]);
        }
    }

    private function getAuthSettings() {
        return [
            'show_qa' => \SettingsHelper::get('controller_auth', 'show_qa', false),
            'qa_param' => \SettingsHelper::get('controller_auth', 'qa_param', 'opt2'),
            'words_array' => \SettingsHelper::get('controller_auth', 'words_array', []),
            'count_auth' => \SettingsHelper::get('controller_auth', 'count_auth', 3),
            'count_time' => \SettingsHelper::get('controller_auth', 'count_time', 20)
        ];
    }

    private function showBlockedPage() {
        $unlockTime = $this->loginAttemptModel->getUnlockTime();
        $remainingTime = max(0, $unlockTime - time());
        $remainingMinutes = (int)ceil($remainingTime / 60);

        $this->render('admin/auth/login_blocked', [
            'unlockTime' => $unlockTime,
            'remainingMinutes' => $remainingMinutes
        ]);
    }

    /**
    * Генерирует контрольный вопрос и сохраняет правильный ответ ТОЛЬКО в сессии сервера
    */
    private function issueSessionQuestion($wordsArray): string {
        $randomQA = $this->getRandomQuestion($wordsArray);
        if ($randomQA === null) {
            unset($_SESSION['admin_login_expected_answer']);
            return LANG_ACTION_AUTH_ADMINLOGIN_NO_QUESTIONS;
        }
        $_SESSION['admin_login_expected_answer'] = (string)$randomQA['answer'];
        return (string)$randomQA['question'];
    }

    private function getRandomQuestion($wordsArray): ?array {
        if (empty($wordsArray) || !is_array($wordsArray)) {
            return null;
        }

        $validQuestions = array_values(array_filter($wordsArray, function($qa) {
            return is_array($qa) && !empty($qa['question']) && isset($qa['answer']) && trim((string)$qa['answer']) !== '';
        }));

        if (empty($validQuestions)) {
            return null;
        }

        $randomIndex = random_int(0, count($validQuestions) - 1);
        return $validQuestions[$randomIndex];
    }

    private function shouldShowQuestions($showQA, $qaParam, $username): bool {
        if (!$showQA) {
            return false;
        }
        $words = \SettingsHelper::get('controller_auth', 'words_array', []);
        if ($this->getRandomQuestion($words) === null) {
            return false;
        }

        switch ($qaParam) {
            case 'opt1':
                return !empty($_SESSION['admin_login_attempt_failed']);

            case 'opt2':
                $lastIP = $this->getLastAdminIP($username);
                $currentIP = $this->loginAttemptModel->getClientIP();
                return $lastIP && $lastIP !== $currentIP;

            case 'opt3':
                return true;

            default:
                return false;
        }
    }

    private function getLastAdminIP($username) {
        if (empty($username)) return null;
        $user = $this->userModel->getByUsername($username);
        return $user['last_admin_ip'] ?? null;
    }

    private function updateLastAdminIP($userId, $ip) {
        $this->db->query(
            "UPDATE users SET last_admin_ip = ? WHERE id = ?",
            [$ip, $userId]
        );
    }

    private function processAdminLogin($username, $password, $authSettings, $currentAttempts) {
        $user = $this->userModel->authenticate($username, $password);
        if ($user && ($user['is_admin'] == 1 || $user['is_admin'] === true)) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = true;

            $this->updateLastAdminIP($user['id'], $this->loginAttemptModel->getClientIP());

            $activityManager = \UserActivityManager::getInstance($this->db);
            if ($activityManager) {
                $activityManager->touch($user['id']);
            }

            unset($_SESSION['admin_login_attempt_failed'], $_SESSION['admin_login_expected_answer']);
            $this->loginAttemptModel->resetAttempts();
            $this->redirect(ADMIN_URL . '/');
        } else {
            $_SESSION['admin_login_attempt_failed'] = true;

            $showQA = !empty($authSettings['show_qa']) && $authSettings['show_qa'] !== '0';
            $qaParam = $authSettings['qa_param'] ?? 'opt2';
            $wordsArray = $authSettings['words_array'] ?? [];

            $shouldShowQA = $this->shouldShowQuestions($showQA, $qaParam, $username);
            $questionText = $shouldShowQA ? $this->issueSessionQuestion($wordsArray) : '';

            $this->render('admin/login', [
                'username' => $username,
                'error' => LANG_ACTION_AUTH_ADMINLOGIN_INVALID_CREDENTIALS,
                'showQuestion' => $shouldShowQA,
                'question' => $questionText,
                'authSettings' => $authSettings,
                'currentAttempts' => $currentAttempts,
                'maxAttempts' => $authSettings['count_auth'] ?? 3
            ]);
        }
    }
}