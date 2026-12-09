<?php

namespace posts\actions;

class Index extends PostAction {

    public function execute() {
        try {

            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $page = max(1, $page);

            $userGroups = $this->getUserGroups();

            $result = $this->postModel->getAllPaginated($page, null, $userGroups);

            $postIds = array_column($result['posts'], 'id');

            $commentsCount = [];
            if (!empty($postIds)) {
                $commentsCount = $this->postModel->getCommentsCountForPosts($postIds);
            }

            $categories = $this->categoryModel->getAll();

            foreach ($result['posts'] as &$post) {
                $postId = $post['id'];
                $count = $commentsCount[$postId] ?? 0;

                $post['comments_count'] = $count;

                if (isset($_SESSION['user_id'])) {
                    $post['userLiked'] = $this->postModel->hasUserLiked($post['id'], $_SESSION['user_id']);
                } else {
                    $post['userLiked'] = false;
                }

                $post['password_protected'] = $post['password_protected'] == 1;
            }

            $pagination = [
                'current_page' => $result['current_page'],
                'total_pages' => $result['pages'],
                'has_more' => $page < $result['pages'],
                'next_url' => $this->getNextPageUrl($page)
            ];

            $this->render('front/index', [
                'posts' => $result['posts'],
                'total_posts' => $result['total'],
                'total_pages' => $result['pages'],
                'current_page' => $result['current_page'],
                'pagination' => $pagination,
                'title' => LANG_ACTION_POSTS_INDEX_PAGE_TITLE,
                'categories' => $categories
            ]);

        } catch (\Exception $e) {
            \Notification::error(sprintf(LANG_ACTION_POSTS_INDEX_ERROR, $e->getMessage()));
            $this->redirect(BASE_URL);
        }
    }

    private function getNextPageUrl($currentPage) {
        $nextPage = $currentPage + 1;
        return BASE_URL . '/posts?page=' . $nextPage;
    }

    private function getUserGroups() {
        $userGroups = [];

        $userGroups[] = 'guest';

        if (isset($_SESSION['user_id'])) {
            try {
                $userModel = new \UserModel($this->db);
                $userGroupIds = $userModel->getUserGroupIds($_SESSION['user_id']);

                if (!empty($userGroupIds)) {
                    $userGroupIds = array_map('strval', $userGroupIds);
                    $userGroups = array_merge($userGroups, $userGroupIds);
                }

            } catch (\Exception $e) {
                DebugLogger::warning(LANG_ACTION_POSTS_INDEX_DEBUG_WARNING, [
                    'file' => __FILE__,
                    'line' => __LINE__,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $userGroups = array_unique($userGroups);

        return $userGroups;
    }
}