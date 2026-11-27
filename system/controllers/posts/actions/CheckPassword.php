<?php

namespace posts\actions;

/**
* Действие проверки пароля для защищенных постов
* @package posts\actions
*/
class CheckPassword extends PostAction {

    /**
    * Метод выполнения проверки пароля
    * @return void
    */
    public function execute() {
        $postId = isset($this->params['id']) ? (int)$this->params['id'] : 0;

        if ($postId <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => LANG_ACTION_POSTS_CHECKPASSWORD_NO_POST_ID]);
            return;
        }

        $post = $this->postModel->getById($postId);
        if (!$post) {
            $this->redirect(BASE_URL ?: '/');
            return;
        }

        $postUrl = BASE_URL . '/post/' . rawurlencode((string)$post['slug']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['password'])) {
            $this->redirect($postUrl . '?error=password');
            return;
        }

        $password = (string)$_POST['password'];
        $result = $this->postModel->checkPassword($postId, $password);

        if ($result) {
            if (!isset($_SESSION['post_access'])) {
                $_SESSION['post_access'] = [];
            }
            $_SESSION['post_access'][$postId] = true;

            $redirectUrl = $this->sanitizeRedirectUrl($_POST['redirect'] ?? '', $postUrl);
            $this->redirect($redirectUrl);
        } else {
            $this->redirect($postUrl . '?error=password');
        }
    }

    /**
    * Разрешает редирект только внутри текущего сайта (защита от Open Redirect)
    */
    private function sanitizeRedirectUrl(string $candidate, string $fallback): string {
        $candidate = trim($candidate);
        if ($candidate === '' || preg_match('/[\r\n\0]/', $candidate)) {
            return $fallback;
        }
        if (strpos($candidate, '/') === 0 && strpos($candidate, '//') !== 0 && strpos($candidate, '/\\') !== 0) {
            return $candidate;
        }
        $baseUrl = rtrim((string)BASE_URL, '/');
        if ($baseUrl !== '' && ($candidate === $baseUrl || strpos($candidate, $baseUrl . '/') === 0)) {
            return $candidate;
        }
        return $fallback;
    }
}