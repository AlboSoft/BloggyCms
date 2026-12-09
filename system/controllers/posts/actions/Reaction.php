<?php

namespace posts\actions;

class Reaction extends PostAction {

    public function execute() {

        header('Content-Type: application/json; charset=UTF-8');

        try {
            if (!\PostReactionsHelper::isEnabled()) {
                throw new \Exception(LANG_ACTION_POSTS_REACTION_DISABLED);
            }

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new \Exception(LANG_ACTION_POSTS_REACTION_INVALID_METHOD);
            }

            $postId = (int)($this->params['id'] ?? 0);
            if ($postId <= 0) {
                throw new \Exception(LANG_ACTION_POSTS_REACTION_NO_POST_ID);
            }

            $isLoggedIn = isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;

            if (!$isLoggedIn && !\PostReactionsHelper::allowGuests()) {
                throw new \Exception(LANG_ACTION_POSTS_REACTION_AUTH_REQUIRED);
            }

            if ($isLoggedIn && class_exists('UserBanHelper') && \UserBanHelper::isBanned((int)$_SESSION['user_id'])) {
                throw new \Exception(LANG_ACTION_POSTS_REACTION_BANNED);
            }

            if ($isLoggedIn && empty($_SESSION['is_admin']) && class_exists('AuthHelper') && !\AuthHelper::can('post_reaction')) {
                throw new \Exception(LANG_ACTION_POSTS_REACTION_NO_ACCESS);
            }

            $reaction = \PostReactionsHelper::resolveKey($_POST['reaction'] ?? '');
            if ($reaction === null) {
                throw new \Exception(LANG_ACTION_POSTS_REACTION_INVALID);
            }

            $post = $this->postModel->getById($postId);
            if (!$post) {
                throw new \Exception(LANG_ACTION_POSTS_REACTION_POST_NOT_FOUND);
            }

            $actorKey = \PostReactionsHelper::actorKey();
            $userId = $isLoggedIn ? (int)$_SESSION['user_id'] : null;

            $result = $this->postModel->toggleReaction($postId, $reaction, $actorKey, $userId);

            if ($result['active'] !== null && !empty($userId) && class_exists('NotificationModel')) {
                try {
                    (new \NotificationModel($this->db))->notifyPostLike((int)$postId, (int)$userId);
                } catch (\Throwable $e) {}
            }

            echo json_encode([
                'success' => true,
                'active' => $result['active'],
                'reactions' => \PostReactionsHelper::summarize($result['summary']),
                'message' => $result['active'] !== null
                    ? LANG_ACTION_POSTS_REACTION_ADDED
                    : LANG_ACTION_POSTS_REACTION_REMOVED
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        exit;
    }
}
