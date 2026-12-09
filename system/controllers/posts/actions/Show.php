<?php

namespace posts\actions;

class Show extends PostAction {

    public function execute() {
        $slug = $this->params['slug'] ?? null;
        if (!$slug) {
            throw new \Exception(LANG_ACTION_POSTS_SHOW_NO_SLUG);
        }

        try {
            $post = $this->postModel->getBySlug($slug);

            if (!$post) {
                \Notification::error(LANG_ACTION_POSTS_SHOW_POST_NOT_FOUND);
                $this->redirect(BASE_URL);
                return;
            }

            $hasAccess = $this->postModel->checkAdultAccess($post['id']);
            if (!$hasAccess) {
                $settingsModel = new \SettingsModel($this->db);
                $settings = $settingsModel->get('controller_posts');
                $action = $settings['adult_content_action'] ?? 'none';

                if ($action === 'redirect_login') {
                    $_SESSION['redirect_after_login'] = BASE_URL . '/post/' . $post['slug'];
                    $this->redirect(BASE_URL . '/login');
                    return;
                } elseif ($action === 'age_check') {
                    $_SESSION['adult_redirect_after'] = BASE_URL . '/post/' . $post['slug'];
                    $this->redirect(BASE_URL . '/post/check-age/' . $post['id']);
                    return;
                }
            }

            $userGroups = $this->getUserGroups();
            $isVisible = $this->postModel->checkPostVisibility($post['id'], $userGroups);

            if (!$isVisible) {
                http_response_code(404);
                $this->render('front/404');
                return;
            }

            $isPasswordProtected = $post['password_protected'] == 1;

            if ($isPasswordProtected) {
                $hasAccess = $this->checkPostAccess($post['id']);

                if (!$hasAccess) {
                    $this->renderPasswordForm($post);
                    return;
                }
            }

            $this->showPost($post);

        } catch (\Exception $e) {
            \Notification::error(LANG_ACTION_POSTS_SHOW_ERROR);
            $this->redirect(BASE_URL);
        }
    }

    private function checkPostAccess($postId) {
        return isset($_SESSION['post_access'][$postId]) && $_SESSION['post_access'][$postId] === true;
    }

    private function renderPasswordForm($post) {
        $this->addBreadcrumb(LANG_ACTION_POSTS_SHOW_BREADCRUMB_HOME, BASE_URL);
        $this->addBreadcrumb(LANG_ACTION_POSTS_SHOW_BREADCRUMB_ALL_POSTS, BASE_URL . '/posts');

        if (!empty($post['category_id'])) {
            $category = $this->categoryModel->getById($post['category_id']);
            if ($category) {
                $this->addBreadcrumb(
                    $category['name'],
                    BASE_URL . '/category/' . $category['slug']
                );
            }
        }

        $this->addBreadcrumb(sprintf(LANG_ACTION_POSTS_SHOW_BREADCRUMB_PROTECTED, $post['title']));
        $this->setPageTitle(sprintf(LANG_ACTION_POSTS_SHOW_PAGE_TITLE_PROTECTED, $post['title']));

        $categories = $this->categoryModel->getAll();
        $category = $this->categoryModel->getById($post['category_id']);
        $createdDate = new \DateTime($post['created_at']);
        $formattedDate = $createdDate->format('d M Y');

        $this->render('front/posts/password', [
            'post' => $post,
            'categories' => $categories,
            'category' => $category,
            'formattedDate' => $formattedDate,
            'error' => isset($_GET['error']) && $_GET['error'] == 'password'
        ]);
    }

    private function showPost($post) {
        $this->addBreadcrumb(LANG_ACTION_POSTS_SHOW_BREADCRUMB_HOME, BASE_URL);
        $this->addBreadcrumb(LANG_ACTION_POSTS_SHOW_BREADCRUMB_ALL_POSTS, BASE_URL . '/posts');

        if (!empty($post['category_id'])) {
            $category = $this->categoryModel->getById($post['category_id']);
            if ($category) {
                $this->addBreadcrumb(
                    $category['name'],
                    BASE_URL . '/category/' . $category['slug']
                );
            }
        }

        $this->addBreadcrumb($post['title']);
        $this->setPageTitle($post['title']);
        $this->postModel->incrementUniqueViews($post['id']);

        $isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
        $userLiked = false;
        $userBookmarked = false;

        if (isset($_SESSION['user_id'])) {
            $userLiked = $this->postModel->hasUserLiked($post['id'], $_SESSION['user_id']);
            $userBookmarked = $this->postModel->hasBookmark($post['id'], $_SESSION['user_id']);
        }

        $commentsData = $this->getComments($post['id'], $isAdmin);
        $comments = $commentsData['tree'];
        $totalComments = $commentsData['total'];
        $tags = $this->tagModel->getForPost($post['id']);
        $post['tags'] = $tags;
        $category = $this->categoryModel->getById($post['category_id']);
        $categories = $this->categoryModel->getAll();
        $processedBlocks = $this->getProcessedBlocks($post['id']);
        $fieldValues = $this->getCustomFields($post['id']);
        $scrollToComment = $_GET['scroll_to_comment'] ?? null;
        $pendingComment = $_GET['pending_comment'] ?? null;
        $post['comments_count'] = $totalComments;

        $reactionsEnabled = class_exists('PostReactionsHelper') && \PostReactionsHelper::isEnabled();
        $reactionSet = [];
        $reactionSummary = [];
        $userReaction = null;
        $reactionsAllowGuests = $reactionsEnabled && \PostReactionsHelper::allowGuests();
        $canReact = $reactionsEnabled && \PostReactionsHelper::canCurrentUserReact();

        if ($reactionsEnabled) {
            $reactionSummary = \PostReactionsHelper::summarize($this->postModel->getReactionsSummary($post['id']));
            $userReaction = $this->postModel->getActorReaction($post['id'], \PostReactionsHelper::actorKey());

            foreach (\PostReactionsHelper::getSet() as $item) {
                $reactionSet[] = [
                    'key' => $item['key'],
                    'icon' => $item['icon'],
                    'title' => $item['title'],
                    'count' => (int)($reactionSummary[$item['key']] ?? 0),
                    'active' => ($userReaction === $item['key'])
                ];
            }
        }

        $seoModel = new \SeoModel($this->db);
        $schemaData = $seoModel->generateBlogPostingSchema($post);

        $this->render('front/posts/show', [
            'post' => $post,
            'tags' => $tags,
            'categories' => $categories,
            'category' => $category,
            'comments' => $comments,
            'totalComments' => $totalComments,
            'commentController' => new \CommentController($this->db),
            'userLiked' => $userLiked,
            'userBookmarked' => $userBookmarked,
            'fieldValues' => $fieldValues,
            'blocks' => $processedBlocks,
            'scrollToComment' => $scrollToComment,
            'pendingComment' => $pendingComment,
            'isAdmin' => $isAdmin,
            'likes_count' => $post['likes_count'] ?? 0,
            'schemaData' => $schemaData,
            'reactionsEnabled' => $reactionsEnabled,
            'reactionSet' => $reactionSet,
            'reactionsAllowGuests' => $reactionsAllowGuests,
            'canReact' => $canReact,
            'isLoggedIn' => isset($_SESSION['user_id']),
            'userReaction' => $userReaction,
            'userBanned' => $reactionsEnabled && \PostReactionsHelper::isCurrentUserBanned()
        ]);
    }

    private function getComments($postId, $isAdmin) {
        $commentController = new \CommentController($this->db);
        return $commentController->getCommentsByPostWithUserData($postId, $isAdmin);
    }

    private function getProcessedBlocks($postId) {
        $blocks = $this->postBlockModel->getByPost($postId);
        $processedBlocks = [];

        $blocksData = [];
        foreach ($blocks as $block) {
            $blocksData[] = [
                'type' => $block['type']
            ];
        }

        if (!empty($blocksData)) {
            $this->postBlockManager->loadFrontendAssetsForBlocks($blocksData);
        }

        foreach ($blocks as $block) {
            $processedBlocks[] = $this->processSingleBlock($block);
        }

        return $processedBlocks;
    }

    private function processSingleBlock($block) {
        $content = $block['content'];
        $settings = $block['settings'];

        if (is_string($content)) {
            $decoded = json_decode($content, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $content = $decoded;
            } else {
                $decoded = json_decode(stripslashes($content), true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $content = $decoded;
                }
            }
        }

        if (!is_array($content)) {
            $content = ['text' => (string)$content];
        }

        if (is_string($settings)) {
            $decodedSettings = json_decode($settings, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decodedSettings)) {
                $settings = $decodedSettings;
            } else {
                $decodedSettings = json_decode(stripslashes($settings), true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decodedSettings)) {
                    $settings = $decodedSettings;
                }
            }
        }

        if (!is_array($settings)) {
            $settings = [];
        }

        $dbSettings = $this->postBlockModel->getBlockSettings($block['type']);
        $blockInstance = $this->postBlockManager->getBlockInstance($block['type']);
        $defaultSettings = $blockInstance ? $blockInstance->getDefaultSettings() : [];
        $mergedSettings = array_merge($defaultSettings, $dbSettings, $settings);

        $processedContent = $this->postBlockManager->processPostBlockContent(
            $content,
            $block['type'],
            $mergedSettings
        );

        return [
            'type' => $block['type'],
            'content' => $processedContent,
            'settings' => $mergedSettings
        ];
    }

    private function getCustomFields($postId) {
        $fieldModel = new \FieldModel($this->db);
        $customFields = $fieldModel->getActiveByEntityType('post');
        $fieldValues = [];

        foreach ($customFields as $field) {
            $fieldValues[$field['system_name']] = [
                'value' => $fieldModel->getFieldValue('post', $postId, $field['system_name']),
                'field' => $field
            ];
        }

        return $fieldValues;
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
                DebugLogger::warning(LANG_ACTION_POSTS_SHOW_DEBUG_WARNING, [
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