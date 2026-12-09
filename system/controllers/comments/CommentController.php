<?php

class CommentController extends Controller {

    private $commentModel;
    private $postModel;
    private $userModel;
    private $categoryModel;

    protected $controllerInfo = [
        'name' => LANG_CONTROLLER_COMMENTS_MANIFEST_NAME,
        'author' => 'BloggyCMS',
        'version' => '1.0.0',
        'has_settings' => true,
        'description' => LANG_CONTROLLER_COMMENTS_MANIFEST_DESCRIPTION
    ];

    public function __construct($db) {
        parent::__construct($db);

        $this->commentModel = new CommentModel($db);
        $this->postModel = new PostModel($db);
        $this->userModel = new UserModel($db);
        $this->categoryModel = new CategoryModel($db);

        AuthHelper::init();
    }

    public function getSystemName() {
        return 'comments';
    }

    private function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public function getUserAvatarFromComment($comment) {

        if (!empty($comment['author_avatar'])) {
            return $this->formatAvatarUrl($comment['author_avatar']);
        }

        if (!empty($comment['user_id'])) {
            try {
                $user = $this->userModel->getById($comment['user_id']);
                if ($user && !empty($user['avatar'])) {
                    return $this->formatAvatarUrl($user['avatar']);
                }
            } catch (Exception $e) {}
        }

        return BASE_URL . '/uploads/avatars/default.png';
    }

    private function formatAvatarUrl($avatar) {
        if (empty($avatar) || $avatar === 'default.jpg' || $avatar === 'default.png') {
            return BASE_URL . '/uploads/avatars/default.png';
        }

        if (strpos($avatar, 'http') === 0) {
            return $avatar;
        } elseif (strpos($avatar, '/') === 0) {
            return BASE_URL . $avatar;
        } elseif (strpos($avatar, '/') === false) {
            return BASE_URL . '/uploads/avatars/' . $avatar;
        } else {
            return BASE_URL . '/' . $avatar;
        }
    }

    public function getUserDisplayName($comment) {
        if (!empty($comment['author_display_name'])) {
            return $comment['author_display_name'];
        }

        if (!empty($comment['author_username'])) {
            return $comment['author_username'];
        }

        if (!empty($comment['author_name'])) {
            return $comment['author_name'];
        }

        if (!empty($comment['user_id'])) {
            try {
                $user = $this->userModel->getById($comment['user_id']);
                if ($user) {
                    if (!empty($user['display_name'])) {
                        return $user['display_name'];
                    } elseif (!empty($user['username'])) {
                        return $user['username'];
                    }
                }
            } catch (Exception $e) {}
        }

        return LANG_CONTROLLER_COMMENTS_ANONYMOUS;
    }

    public function getCommentWithUserData($comment) {

        $parentId = isset($comment['parent_id']) && $comment['parent_id'] !== null
            ? (int)$comment['parent_id']
            : null;

        $userId = isset($comment['user_id']) ? (int)$comment['user_id'] : null;
        $currentUserId = Auth::getUserId();

        $canEdit = AuthHelper::canEditComment($userId);
        $canDelete = AuthHelper::canDeleteComment($userId);
        $canReply = AuthHelper::canAddComment();
        $isOwnComment = $currentUserId && $userId && $currentUserId == $userId;

        $userGroups = [];
        if ($userId) {
            try {
                $groupIds = $this->userModel->getUserGroups($userId);

                if (!empty($groupIds)) {
                    foreach ($groupIds as $groupId) {
                        $group = $this->userModel->getGroupById($groupId);
                        if ($group) {
                            $userGroups[] = [
                                'id' => (int)$group['id'],
                                'name' => $group['name']
                            ];
                        }
                    }
                }
            } catch (Exception $e) {}
        }

        $isAdmin = false;
        if ($userId) {
            try {
                $user = $this->userModel->getById($userId);
                $isAdmin = $user && (!empty($user['is_admin']) || $user['is_admin'] == 1);
            } catch (Exception $e) {}
        }

        $showLastAchievement = \UserModel::isShowLastAchievementEnabled();
        $lastAchievement = null;

        if ($showLastAchievement && $userId) {
            try {
                $lastAchievement = $this->userModel->getLastAchievement($userId);
            } catch (Exception $e) {}
        }

        $createdAt = $comment['created_at'];
        $now = time();
        $commentTime = strtotime($createdAt);

        if (($now - $commentTime) < 300) {
            $displayDate = LANG_CONTROLLER_COMMENTS_JUST_NOW;
        } else {
            $displayDate = date('d.m.Y H:i', $commentTime);
        }

        $wasEdited = false;
        $updatedAtDisplay = null;

        if (!empty($comment['updated_at'])) {
            $updatedAt = strtotime($comment['updated_at']);
            $createdAtTime = strtotime($comment['created_at']);
            $wasEdited = ($updatedAt - $createdAtTime) > 1;

            if ($wasEdited) {
                $updatedAtDisplay = date('d.m.Y H:i', $updatedAt);
            }
        }

        return [
            'id' => (int)$comment['id'],
            'post_id' => (int)$comment['post_id'],
            'user_id' => $userId,
            'parent_id' => $parentId,
            'content' => $comment['content'],
            'status' => $comment['status'],
            'created_at' => $displayDate,
            'updated_at' => $updatedAtDisplay,
            'was_edited' => $wasEdited,
            'author_name' => $this->getUserDisplayName($comment),
            'author_username' => $comment['author_username'] ?? null,
            'author_avatar' => $this->getUserAvatarFromComment($comment),
            'is_pending' => $comment['status'] === 'pending',
            'is_own_comment' => $isOwnComment,
            'is_admin' => $isAdmin,
            'user_groups' => $userGroups,
            'can_edit' => $canEdit,
            'can_delete' => $canDelete,
            'can_reply' => $canReply,
            'show_last_achievement' => $showLastAchievement,
            'last_achievement' => $lastAchievement
        ];
    }

    public function getCommentsByPostWithUserData($postId, $includePending = false) {
        $viewAllPending = AuthHelper::canViewAllComments();
        $comments = $this->commentModel->getCommentsByPost($postId, $includePending || $viewAllPending);
        $processedComments = [];
        foreach ($comments as $comment) {
            $processedComments[] = $this->getCommentWithUserData($comment);
        }
        $structuredComments = $this->buildCommentTree($processedComments);

        $totalCount = $this->countCommentsRecursive($structuredComments);

        return [
            'tree' => $structuredComments,
            'total' => $totalCount,
            'raw_count' => count($comments)
        ];
    }

    private function countCommentsRecursive($comments) {
        $count = 0;
        foreach ($comments as $comment) {
            $count++;
            if (!empty($comment['replies'])) {
                $count += $this->countCommentsRecursive($comment['replies']);
            }
        }
        return $count;
    }

    public function getCommentAction($id) {
        if (!$this->isAjaxRequest()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => LANG_CONTROLLER_COMMENTS_AJAX_ONLY]);
            return;
        }

        try {
            $comment = $this->commentModel->getCommentById($id);

            if (!$comment) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => LANG_CONTROLLER_COMMENTS_NOT_FOUND]);
                return;
            }

            $commentWithUserData = $this->getCommentWithUserData($comment);

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'comment' => $commentWithUserData
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => LANG_CONTROLLER_COMMENTS_GET_ERROR . $e->getMessage()
            ]);
        }
    }

    private function buildCommentTree($comments) {
        $commentsByParent = [];
        foreach ($comments as $comment) {
            $parentId = isset($comment['parent_id']) ? (int)$comment['parent_id'] : 0;
            if (!isset($commentsByParent[$parentId])) {
                $commentsByParent[$parentId] = [];
            }
            $commentsByParent[$parentId][] = $comment;
        }

        $buildTree = function($parentId) use (&$buildTree, $commentsByParent) {
            $result = [];

            if (isset($commentsByParent[$parentId])) {
                foreach ($commentsByParent[$parentId] as $comment) {
                    $children = $buildTree($comment['id']);
                    if (!empty($children)) {
                        $comment['replies'] = $children;
                    }
                    $result[] = $comment;
                }
            }

            usort($result, function($a, $b) {
                return strtotime($a['created_at']) - strtotime($b['created_at']);
            });

            return $result;
        };

        return $buildTree(0);
    }

    public function adminIndexAction() {
        $action = new \comments\actions\AdminIndex($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function adminEditAction($id) {
        $action = new \comments\actions\AdminEdit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function adminDeleteAction($id) {
        $action = new \comments\actions\AdminDelete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function adminApproveAction($id) {
        $action = new \comments\actions\AdminApprove($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function addAction() {
        $action = new \comments\actions\Add($this->db);
        $action->setController($this);
        return $action->execute();
    }

    public function captchaRefreshAction() {
        header('Content-Type: application/json; charset=UTF-8');
        if (!\CaptchaHelper::isRequiredForComments()) {
            echo json_encode(['success' => true, 'html' => '']);
            return;
        }
        echo json_encode([
            'success' => true,
            'html' => \CaptchaHelper::renderForComments()
        ]);
    }

    public function deleteAction($id) {
        $action = new \comments\actions\Delete($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }

    public function editAction($id) {
        $action = new \comments\actions\Edit($this->db, ['id' => $id]);
        $action->setController($this);
        return $action->execute();
    }
}