<?php

class CommentModel implements ModelAPI {

    use APIAware;

    protected $allowedAPIMethods = [
        'getCommentsByPost',
        'getReplies',
        'getTotalCommentsByPost',
        'getCommentWithUserData',
        'addComment',
        'updateComment',
        'deleteComment'
    ];

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function addComment($data) {
        try {
            $sql = "INSERT INTO comments (post_id, user_id, parent_id, author_name, author_email, content, status) 
                    VALUES (:post_id, :user_id, :parent_id, :author_name, :author_email, :content, :status)";

            $result = $this->db->query($sql, [
                ':post_id' => $data['post_id'],
                ':user_id' => $data['user_id'],
                ':parent_id' => $data['parent_id'],
                ':author_name' => $data['author_name'],
                ':author_email' => $data['author_email'],
                ':content' => $data['content'],
                ':status' => $data['status']
            ]);

            return $result;
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function getCommentsByPost($postId, $includePending = false) {

        $isAdmin = Auth::isAdmin();
        $currentUserId = Auth::getUserId();

        $canSeeAllPending = false;
        if (class_exists('AuthHelper')) {
            $canSeeAllPending = AuthHelper::canViewAllComments();
        }

        $sql = "SELECT c.*, 
                u.username as author_username,
                u.display_name as author_display_name,
                u.avatar as author_avatar
                FROM comments c 
                LEFT JOIN users u ON c.user_id = u.id 
                WHERE c.post_id = ?";

        $params = [$postId];

        if (!$includePending && !$canSeeAllPending) {
            if ($currentUserId) {
                $sql .= " AND (c.status = 'approved' OR (c.status = 'pending' AND c.user_id = ?))";
                $params[] = $currentUserId;
            } else {
                $sql .= " AND c.status = 'approved'";
            }
        } else if (!$includePending) {
            $sql .= " AND c.status != 'spam'";
        }

        $sql .= " ORDER BY 
                COALESCE(parent_id, 0) ASC,
                created_at ASC";

        return $this->db->fetchAll($sql, $params);
    }

    public function getCommentById($id) {
        $sql = "SELECT * FROM comments WHERE id = :id";
        return $this->db->fetch($sql, [':id' => $id]);
    }

    public function deleteComment($id) {
        $sql = "DELETE FROM comments WHERE id = :id";
        return $this->db->query($sql, [':id' => $id]);
    }

    public function getReplies($parentId) {
        $sql = "SELECT c.*, u.username as author_username 
                FROM comments c 
                LEFT JOIN users u ON c.user_id = u.id 
                WHERE c.parent_id = :parent_id AND c.status = 'approved' 
                ORDER BY c.created_at ASC";
        return $this->db->fetchAll($sql, [':parent_id' => $parentId]);
    }

    public function getAllComments($page = 1, $perPage = 20) {

        $page = (int)$page;
        $perPage = (int)$perPage;

        $totalComments = $this->db->fetch(
            "SELECT COUNT(*) as count FROM comments"
        )['count'];

        $offset = ($page - 1) * $perPage;

        $sql = "SELECT c.*, p.title as post_title, u.username as author_username 
                FROM comments c 
                LEFT JOIN posts p ON c.post_id = p.id 
                LEFT JOIN users u ON c.user_id = u.id 
                ORDER BY c.created_at DESC 
                LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

        $comments = $this->db->fetchAll($sql);

        return [
            'comments' => $comments,
            'total' => $totalComments,
            'pages' => ceil($totalComments / $perPage),
            'current_page' => $page
        ];
    }

    public function getTotalComments() {
        return $this->db->fetch("SELECT COUNT(*) as count FROM comments")['count'];
    }

    public function approveComment($id) {
        try {
            $id = (int)$id;
            $sql = "UPDATE comments SET status = 'approved' WHERE id = :id";
            $result = $this->db->query($sql, [':id' => $id]);

            if ($result->rowCount() === 0) {
                throw new \Exception('Комментарий не найден или уже одобрен');
            }

            return true;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateComment($id, $data) {
        try {
            $id = (int)$id;

            $fields = [];
            $params = [];

            if (isset($data['content'])) {
                $fields[] = 'content = :content';
                $params[':content'] = $data['content'];
            }

            if (isset($data['status'])) {
                $fields[] = 'status = :status';
                $params[':status'] = $data['status'];
            }

            if (isset($data['author_name'])) {
                $fields[] = 'author_name = :author_name';
                $params[':author_name'] = $data['author_name'];
            }

            if (isset($data['author_email'])) {
                $fields[] = 'author_email = :author_email';
                $params[':author_email'] = $data['author_email'];
            }

            if (empty($fields)) {
                throw new \Exception('Нет данных для обновления');
            }

            $params[':id'] = $id;

            $sql = "UPDATE comments SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = :id";

            $result = $this->db->query($sql, $params);

            if ($result->rowCount() === 0) {
                throw new \Exception('Комментарий не найден или данные не изменились');
            }

            return true;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getTotalCommentsByPost($postId, $includePending = false) {
        $sql = "SELECT COUNT(*) as count FROM comments WHERE post_id = ?";
        $params = [$postId];

        if (!$includePending) {
            $currentUserId = Auth::getUserId();

            if ($currentUserId) {
                $sql .= " AND (status = 'approved' OR (status = 'pending' AND user_id = ?))";
                $params[] = $currentUserId;
            } else {
                $sql .= " AND status = 'approved'";
            }
        } else {
            $sql .= " AND (status = 'approved' OR status = 'pending')";
        }

        return $this->db->fetch($sql, $params)['count'];
    }

    public function getChildCommentsRecursive($parentId) {
        $sql = "SELECT id FROM comments WHERE parent_id = ?";
        $childIds = $this->db->fetchAll($sql, [$parentId]);

        $allChildIds = [];
        foreach ($childIds as $child) {
            $allChildIds[] = $child['id'];
            $nestedIds = $this->getChildCommentsRecursive($child['id']);
            $allChildIds = array_merge($allChildIds, $nestedIds);
        }

        return $allChildIds;
    }

    public function deleteCommentRecursive($id) {
        try {
            $childIds = $this->getChildCommentsRecursive($id);
            $allIds = array_merge([$id], $childIds);

            $placeholders = implode(',', array_fill(0, count($allIds), '?'));
            $sql = "DELETE FROM comments WHERE id IN ($placeholders)";

            return $this->db->query($sql, $allIds);

        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getUserGroupsFromComment($comment) {
        $userId = $comment['user_id'] ?? null;
        if (!$userId) {
            return [];
        }

        try {
            $groupIds = $this->userModel->getUserGroups($userId);

            if (empty($groupIds)) {
                return [];
            }

            $groups = [];
            foreach ($groupIds as $groupId) {
                $group = $this->userModel->getGroupById($groupId);
                if ($group) {
                    $groups[] = [
                        'id' => $group['id'],
                        'name' => $group['name']
                    ];
                }
            }

            return $groups;
        } catch (Exception $e) {
            return [];
        }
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
        $userGroups = $this->getUserGroupsFromComment($comment);

        $isAdmin = false;
        if ($userId) {
            try {
                $user = $this->userModel->getById($userId);
                $isAdmin = $user && (!empty($user['is_admin']) || $user['is_admin'] == 1);
            } catch (Exception $e) {}
        }

        return [
            'id' => (int)$comment['id'],
            'post_id' => (int)$comment['post_id'],
            'user_id' => $userId,
            'parent_id' => $parentId,
            'content' => $comment['content'],
            'status' => $comment['status'],
            'created_at' => $comment['created_at'],
            'updated_at' => $comment['updated_at'],
            'author_name' => $this->getUserDisplayName($comment),
            'author_avatar' => $this->getUserAvatarFromComment($comment),
            'is_pending' => $comment['status'] === 'pending',
            'is_own_comment' => $isOwnComment,
            'is_admin' => $isAdmin,
            'user_groups' => $userGroups,
            'can_edit' => $canEdit,
            'can_delete' => $canDelete,
            'can_reply' => $canReply
        ];
    }

}