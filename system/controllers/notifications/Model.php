<?php

class NotificationModel implements ModelAPI {

    use APIAware;

    protected $allowedAPIMethods = [
        'getUserNotifications',
        'getUserNotificationsWithDetails',
        'getUnreadCount',
        'getStats',
        'markAsRead',
        'markAllAsRead',
        'delete',
        'clearRead'
    ];

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function add($data) {
        $sql = "INSERT INTO notifications (type, title, message, data, user_id, created_by) 
                VALUES (:type, :title, :message, :data, :user_id, :created_by)";

        return $this->db->query($sql, [
            ':type' => $data['type'],
            ':title' => $data['title'],
            ':message' => $data['message'],
            ':data' => json_encode($data['data'] ?? []),
            ':user_id' => $data['user_id'] ?? null,
            ':created_by' => $data['created_by'] ?? null
        ]);
    }

    private function getAdminUsers() {
        $sql = "SELECT id FROM users WHERE is_admin = 1";
        return $this->db->fetchAll($sql);
    }

    public function getUserNotifications($userId, $limit = 10, $offset = 0, $unreadOnly = false) {
        $sql = "SELECT n.*, u.username as created_by_username
                FROM notifications n
                LEFT JOIN users u ON n.created_by = u.id
                WHERE n.user_id = :user_id";

        $params = [':user_id' => $userId];

        if ($unreadOnly) {
            $sql .= " AND n.is_read = 0";
        }

        $sql .= " ORDER BY n.created_at DESC 
                  LIMIT :limit OFFSET :offset";

        $params[':limit'] = $limit;
        $params[':offset'] = $offset;

        return $this->db->fetchAll($sql, $params);
    }

    public function getUnreadCount($userId) {
        $sql = "SELECT COUNT(*) as count 
                FROM notifications 
                WHERE user_id = :user_id AND is_read = 0";

        $result = $this->db->fetch($sql, [':user_id' => $userId]);
        return $result['count'] ?? 0;
    }

    public function markAsRead($id, $userId) {
        $sql = "UPDATE notifications 
                SET is_read = 1, read_at = CURRENT_TIMESTAMP 
                WHERE id = :id AND user_id = :user_id";

        return $this->db->query($sql, [
            ':id' => $id,
            ':user_id' => $userId
        ]);
    }

    public function markAllAsRead($userId) {
        $sql = "UPDATE notifications 
                SET is_read = 1, read_at = CURRENT_TIMESTAMP 
                WHERE user_id = :user_id AND is_read = 0";

        return $this->db->query($sql, [':user_id' => $userId]);
    }

    public function delete($id, $userId) {
        $sql = "DELETE FROM notifications WHERE id = :id AND user_id = :user_id";
        return $this->db->query($sql, [
            ':id' => $id,
            ':user_id' => $userId
        ]);
    }

    public function clearRead($userId) {
        $sql = "DELETE FROM notifications WHERE user_id = :user_id AND is_read = 1";
        return $this->db->query($sql, [':user_id' => $userId]);
    }

    public function getStats($userId) {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
                    SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as read_count,
                    COUNT(DISTINCT type) as types_count
                FROM notifications 
                WHERE user_id = :user_id";

        return $this->db->fetch($sql, [':user_id' => $userId]);
    }

    public function addNewCommentNotification($commentId, $commentData = []) {
        try {

            $commentModel = new \CommentModel($this->db);
            $comment = $commentModel->getCommentById($commentId);

            if (!$comment) {
                return false;
            }

            $postModel = new \PostModel($this->db);
            $post = $postModel->getById($comment['post_id']);

            $authorName = $comment['author_name'] ?? 'Аноним';
            if (!empty($comment['user_id'])) {
                $userModel = new \UserModel($this->db);
                $user = $userModel->getById($comment['user_id']);
                if ($user) {
                    $authorName = $user['display_name'] ?? $user['username'] ?? $authorName;
                }
            }

            $contentPreview = $comment['content'];
            if (mb_strlen($contentPreview) > 150) {
                $contentPreview = mb_substr($contentPreview, 0, 150) . '...';
            }

            $data = [
                'type' => 'new_comment',
                'title' => 'Новый комментарий на модерацию',
                'message' => "{$authorName} оставил комментарий",
                'data' => [
                    'comment_id' => $commentId,
                    'post_id' => $comment['post_id'],
                    'post_title' => $post['title'] ?? 'Неизвестный пост',
                    'post_slug' => $post['slug'] ?? '',
                    'author_name' => $authorName,
                    'author_email' => $comment['author_email'] ?? null,
                    'content_preview' => $contentPreview,
                    'content_full' => $comment['content'],
                    'created_at' => $comment['created_at']
                ],
                'created_by' => $comment['user_id'] ?? null
            ];

            $admins = $this->getAdminUsers();
            foreach ($admins as $admin) {
                $data['user_id'] = $admin['id'];
                $this->add($data);
            }

            return true;

        } catch (\Exception $e) {
            return false;
        }
    }

    public function getUserNotificationsWithDetails($userId, $limit = 10, $offset = 0, $unreadOnly = false) {
        $sql = "SELECT n.*, u.username as created_by_username,
                       u.avatar as created_by_avatar,
                       u.display_name as created_by_display_name
                FROM notifications n
                LEFT JOIN users u ON n.created_by = u.id
                WHERE n.user_id = :user_id";

        $params = [':user_id' => $userId];

        if ($unreadOnly) {
            $sql .= " AND n.is_read = 0";
        }

        $sql .= " ORDER BY n.created_at DESC 
                  LIMIT :limit OFFSET :offset";

        $params[':limit'] = $limit;
        $params[':offset'] = $offset;

        $notifications = $this->db->fetchAll($sql, $params);

        foreach ($notifications as &$notification) {
            $data = json_decode($notification['data'] ?? '{}', true);

            if ($notification['type'] === 'new_comment' && !empty($data['post_id'])) {
                try {
                    $postModel = new \PostModel($this->db);
                    $post = $postModel->getById($data['post_id']);

                    if ($post) {
                        $data['post_url'] = BASE_URL . '/post/' . $post['slug'];
                        $data['post_title'] = $post['title'];

                        if (empty($data['content_preview']) && !empty($data['content_full'])) {
                            $content = $data['content_full'];
                            $data['content_preview'] = mb_strlen($content) > 150
                                ? mb_substr($content, 0, 150) . '...'
                                : $content;
                        }
                    }
                } catch (\Exception $e) {
                }
            }

            $notification['data'] = json_encode($data);
        }

        return $notifications;
    }

    public function addNewUserNotification($userId, $userData) {
        try {

            $notifyEnabled = \SettingsHelper::get('controller_notifications', 'notify_on_user_registration', true);

            if (!$notifyEnabled) {
                return false;
            }

            $username = $userData['username'] ?? '';
            $email = $userData['email'] ?? '';
            $displayName = $userData['display_name'] ?? $username;

            $userModel = new \UserModel($this->db);

            $admins = $userModel->getAdmins();

            if (empty($admins)) {
                return false;
            }

            $message = "Зарегистрирован новый пользователь: {$displayName}";

            foreach ($admins as $admin) {
                $this->add([
                    'type' => 'new_user',
                    'title' => 'Новый пользователь',
                    'message' => $message,
                    'data' => json_encode([
                        'user_id' => $userId,
                        'username' => $username,
                        'display_name' => $displayName,
                        'email' => $email,
                        'created_at' => date('Y-m-d H:i:s')
                    ]),
                    'user_id' => $admin['id'],
                    'created_by' => $userId
                ]);
            }

            return true;

        } catch (\Exception $e) {
            return false;
        }
    }

    public function getForUser($userId, $limit = 20, $offset = 0, $type = 'all') {
        $sql = "SELECT n.*, u.username as created_by_username, u.display_name as created_by_display_name
                FROM notifications n
                LEFT JOIN users u ON n.created_by = u.id
                WHERE n.user_id = :user_id";
        $params = [':user_id' => (int)$userId];

        if ($type === 'unread') {
            $sql .= " AND n.is_read = 0";
        } elseif ($type !== 'all' && $type !== '') {
            $sql .= " AND n.type = :type";
            $params[':type'] = $type;
        }

        $sql .= " ORDER BY n.is_read ASC, n.created_at DESC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        return $this->db->fetchAll($sql, $params);
    }

    public function countForUser($userId, $type = 'all') {
        $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id";
        $params = [':user_id' => (int)$userId];

        if ($type === 'unread') {
            $sql .= " AND is_read = 0";
        } elseif ($type !== 'all' && $type !== '') {
            $sql .= " AND type = :type";
            $params[':type'] = $type;
        }

        $result = $this->db->fetch($sql, $params);
        return (int)($result['count'] ?? 0);
    }

    public function getLatest($userId, $limit = 5) {
        return $this->db->fetchAll(
            "SELECT * FROM notifications WHERE user_id = :user_id ORDER BY is_read ASC, created_at DESC LIMIT " . (int)$limit,
            [':user_id' => (int)$userId]
        );
    }

    public function notifyCommentPending($commentId) {
        return $this->notifyCommentStatus($commentId, 'pending');
    }

    public function notifyCommentApproved($commentId) {
        return $this->notifyCommentStatus($commentId, 'approved');
    }

    public function notifyCommentRejected($commentId) {
        return $this->notifyCommentStatus($commentId, 'rejected');
    }

    private function notifyCommentStatus($commentId, $status) {
        try {
            $commentModel = new \CommentModel($this->db);
            $comment = $commentModel->getCommentById($commentId);

            if (!$comment || empty($comment['user_id'])) {
                return false;
            }

            $postModel = new \PostModel($this->db);
            $post = $postModel->getById($comment['post_id']);
            $postTitle = $post['title'] ?? LANG_NOTIFICATIONMODEL_UNKNOWN_POST;
            $postSlug = $post['slug'] ?? '';

            $titles = [
                'pending'  => LANG_NOTIFICATIONMODEL_COMMENT_PENDING_TITLE,
                'approved' => LANG_NOTIFICATIONMODEL_COMMENT_APPROVED_TITLE,
                'rejected' => LANG_NOTIFICATIONMODEL_COMMENT_REJECTED_TITLE,
            ];
            $messages = [
                'pending'  => sprintf(LANG_NOTIFICATIONMODEL_COMMENT_PENDING_MESSAGE, $postTitle),
                'approved' => sprintf(LANG_NOTIFICATIONMODEL_COMMENT_APPROVED_MESSAGE, $postTitle),
                'rejected' => sprintf(LANG_NOTIFICATIONMODEL_COMMENT_REJECTED_MESSAGE, $postTitle),
            ];

            $actorId = (int)($_SESSION['user_id'] ?? 0);

            return (bool)$this->add([
                'type' => 'comment_' . $status,
                'title' => $titles[$status] ?? LANG_NOTIFICATIONMODEL_COMMENT_TITLE,
                'message' => $messages[$status] ?? '',
                'data' => [
                    'comment_id' => (int)$commentId,
                    'post_id' => (int)$comment['post_id'],
                    'post_title' => $postTitle,
                    'post_slug' => $postSlug,
                ],
                'user_id' => (int)$comment['user_id'],
                'created_by' => $status === 'pending' ? null : ($actorId ?: null),
            ]);

        } catch (\Throwable $e) {
            return false;
        }
    }

    public function notifyAchievementUnlocked($userId, $achievement) {
        try {
            $userId = (int)$userId;
            if ($userId <= 0 || empty($achievement['name'])) {
                return false;
            }

            return (bool)$this->add([
                'type' => 'achievement_unlocked',
                'title' => LANG_NOTIFICATIONMODEL_ACHIEVEMENT_TITLE,
                'message' => sprintf(LANG_NOTIFICATIONMODEL_ACHIEVEMENT_MESSAGE, $achievement['name']),
                'data' => [
                    'achievement_id' => (int)($achievement['id'] ?? 0),
                    'achievement_name' => $achievement['name'],
                    'achievement_image' => $achievement['image'] ?? '',
                    'achievement_icon' => $achievement['icon'] ?? '',
                ],
                'user_id' => $userId,
                'created_by' => null,
            ]);

        } catch (\Throwable $e) {
            return false;
        }
    }

    public function notifyPostComment($commentId) {
        try {
            $commentModel = new \CommentModel($this->db);
            $comment = $commentModel->getCommentById($commentId);

            if (!$comment || empty($comment['post_id'])) {
                return false;
            }

            $post = (new \PostModel($this->db))->getById((int)$comment['post_id']);

            if (!$post || empty($post['user_id'])) {
                return false;
            }

            $authorId = (int)$post['user_id'];
            $commenterId = (int)($comment['user_id'] ?? 0);

            if ($commenterId === $authorId) {
                return false;
            }

            $commenterName = trim((string)($comment['author_name'] ?? ''));

            if ($commenterName === '' && $commenterId > 0) {
                $commenter = (new \UserModel($this->db))->getById($commenterId);
                if ($commenter) {
                    $commenterName = $commenter['display_name'] ?: $commenter['username'];
                }
            }

            if ($commenterName === '') {
                $commenterName = LANG_NOTIFICATIONMODEL_GUEST_NAME;
            }

            return (bool)$this->add([
                'type' => 'post_comment',
                'title' => LANG_NOTIFICATIONMODEL_POST_COMMENT_TITLE,
                'message' => sprintf(LANG_NOTIFICATIONMODEL_POST_COMMENT_MESSAGE, $commenterName, $post['title']),
                'data' => [
                    'post_id' => (int)$post['id'],
                    'post_title' => $post['title'],
                    'post_slug' => $post['slug'] ?? '',
                    'comment_id' => (int)$commentId,
                ],
                'user_id' => $authorId,
                'created_by' => $commenterId > 0 ? $commenterId : null,
            ]);

        } catch (\Throwable $e) {
            return false;
        }
    }

    public function notifyPostLike($postId, $likedByUserId) {
        try {
            $post = (new \PostModel($this->db))->getById((int)$postId);

            if (!$post || empty($post['user_id'])) {
                return false;
            }

            $authorId = (int)$post['user_id'];

            if ($authorId === (int)$likedByUserId) {
                return false;
            }

            $likesCount = (int)($post['likes_count'] ?? 0);

            try {
                $reactionsCount = (int)$this->db->fetchValue(
                    "SELECT COUNT(*) FROM post_reactions WHERE post_id = ?",
                    [(int)$postId]
                );
                $likesCount = max($likesCount, $reactionsCount);
            } catch (\Throwable $e) {

            }

            $likesCount = max(1, $likesCount);
            $title = LANG_NOTIFICATIONMODEL_POST_LIKE_TITLE;
            $message = sprintf(LANG_NOTIFICATIONMODEL_POST_LIKE_MESSAGE, $post['title'], $likesCount);

            $rows = $this->db->fetchAll(
                "SELECT id, data FROM notifications
                 WHERE user_id = :user_id AND type = 'post_like' AND is_read = 0
                 ORDER BY id DESC LIMIT 20",
                [':user_id' => $authorId]
            );

            foreach ($rows as $row) {
                $data = json_decode((string)$row['data'], true);
                if (is_array($data) && (int)($data['post_id'] ?? 0) === (int)$postId) {
                    $this->db->query(
                        "UPDATE notifications
                         SET title = :title, message = :message, created_at = NOW(), created_by = :created_by
                         WHERE id = :id",
                        [
                            ':title' => $title,
                            ':message' => $message,
                            ':created_by' => (int)$likedByUserId ?: null,
                            ':id' => (int)$row['id'],
                        ]
                    );

                    return true;
                }
            }

            return (bool)$this->add([
                'type' => 'post_like',
                'title' => $title,
                'message' => $message,
                'data' => [
                    'post_id' => (int)$post['id'],
                    'post_title' => $post['title'],
                    'post_slug' => $post['slug'] ?? '',
                    'likes_count' => $likesCount,
                ],
                'user_id' => $authorId,
                'created_by' => (int)$likedByUserId ?: null,
            ]);

        } catch (\Throwable $e) {
            return false;
        }
    }

    public function notifyPostPending($postId) {
        try {
            $post = (new \PostModel($this->db))->getById((int)$postId);

            if (!$post || empty($post['user_id'])) {
                return false;
            }

            return (bool)$this->add([
                'type' => 'post_pending',
                'title' => LANG_NOTIFICATIONMODEL_POST_PENDING_TITLE,
                'message' => sprintf(LANG_NOTIFICATIONMODEL_POST_PENDING_MESSAGE, $post['title']),
                'data' => [
                    'post_id' => (int)$post['id'],
                    'post_title' => $post['title'],
                    'post_slug' => $post['slug'] ?? '',
                ],
                'user_id' => (int)$post['user_id'],
                'created_by' => null,
            ]);

        } catch (\Throwable $e) {
            return false;
        }
    }

    public function notifyAdminsPostPending($postId) {
        try {
            $post = (new \PostModel($this->db))->getById((int)$postId);

            if (!$post) {
                return false;
            }

            $author = null;
            if (!empty($post['user_id'])) {
                $author = (new \UserModel($this->db))->getById((int)$post['user_id']);
            }

            $authorName = $author
                ? ($author['display_name'] ?: $author['username'])
                : LANG_NOTIFICATIONMODEL_GUEST_NAME;

            $result = false;

            foreach ($this->getAdminUsers() as $admin) {
                $adminId = (int)$admin['id'];

                if (!empty($post['user_id']) && $adminId === (int)$post['user_id']) {
                    continue;
                }

                $result = (bool)$this->add([
                    'type' => 'post_review',
                    'title' => LANG_NOTIFICATIONMODEL_POST_REVIEW_TITLE,
                    'message' => sprintf(LANG_NOTIFICATIONMODEL_POST_REVIEW_MESSAGE, $post['title'], $authorName),
                    'data' => [
                        'post_id' => (int)$post['id'],
                        'post_title' => $post['title'],
                        'post_slug' => $post['slug'] ?? '',
                        'author' => $authorName,
                    ],
                    'user_id' => $adminId,
                    'created_by' => !empty($post['user_id']) ? (int)$post['user_id'] : null,
                ]) || $result;
            }

            return $result;

        } catch (\Throwable $e) {
            return false;
        }
    }

    public function notifyPostModerated($postId, $status, $reason = null) {
        try {
            $post = (new \PostModel($this->db))->getById((int)$postId);

            if (!$post || empty($post['user_id'])) {
                return false;
            }

            if ($status === 'published') {
                $title = LANG_NOTIFICATIONMODEL_POST_APPROVED_TITLE;
                $message = sprintf(LANG_NOTIFICATIONMODEL_POST_APPROVED_MESSAGE, $post['title']);
            } else {
                $title = LANG_NOTIFICATIONMODEL_POST_REJECTED_TITLE;
                $message = sprintf(LANG_NOTIFICATIONMODEL_POST_REJECTED_MESSAGE, $post['title']);

                if (!empty($reason)) {
                    $message .= ' ' . sprintf(LANG_NOTIFICATIONMODEL_POST_REJECTED_REASON, $reason);
                }
            }

            return (bool)$this->add([
                'type' => $status === 'published' ? 'post_approved' : 'post_rejected',
                'title' => $title,
                'message' => $message,
                'data' => [
                    'post_id' => (int)$post['id'],
                    'post_title' => $post['title'],
                    'post_slug' => $post['slug'] ?? '',
                    'reason' => $reason,
                ],
                'user_id' => (int)$post['user_id'],
                'created_by' => (int)($_SESSION['user_id'] ?? 0) ?: null,
            ]);

        } catch (\Throwable $e) {
            return false;
        }
    }

    public function notifyBan($userId, $ban = []) {
        try {
            $userId = (int)$userId;
            if ($userId <= 0) {
                return false;
            }

            $expiresAt = $ban['expires_at'] ?? null;
            $message = $expiresAt
                ? sprintf(LANG_NOTIFICATIONMODEL_BAN_MESSAGE_UNTIL, date('d.m.Y H:i', strtotime($expiresAt)))
                : LANG_NOTIFICATIONMODEL_BAN_MESSAGE_FOREVER;

            return (bool)$this->add([
                'type' => 'user_ban',
                'title' => LANG_NOTIFICATIONMODEL_BAN_TITLE,
                'message' => $message,
                'data' => [
                    'reason' => $ban['reason'] ?? '',
                    'banned_by_name' => $ban['banned_by_name'] ?? '',
                    'expires_at' => $expiresAt,
                ],
                'user_id' => $userId,
                'created_by' => !empty($ban['banned_by']) ? (int)$ban['banned_by'] : null,
            ]);

        } catch (\Throwable $e) {
            return false;
        }
    }

    public function broadcast($title, $message, array $userIds, $createdBy = null) {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $userIds = array_filter($userIds, function ($id) {
            return $id > 0;
        });

        if (empty($userIds) || trim((string)$title) === '') {
            return 0;
        }

        $sent = 0;
        foreach (array_chunk($userIds, 200) as $chunk) {
            $placeholders = [];
            $params = [];
            foreach ($chunk as $index => $userId) {
                $placeholders[] = "(:type_{$index}, :title_{$index}, :message_{$index}, :data_{$index}, :user_id_{$index}, :created_by_{$index})";
                $params[":type_{$index}"] = 'admin_broadcast';
                $params[":title_{$index}"] = $title;
                $params[":message_{$index}"] = $message;
                $params[":data_{$index}"] = json_encode(['is_html' => true]);
                $params[":user_id_{$index}"] = $userId;
                $params[":created_by_{$index}"] = $createdBy !== null ? (int)$createdBy : null;
            }

            $sql = "INSERT INTO notifications (type, title, message, data, user_id, created_by) VALUES "
                . implode(', ', $placeholders);

            try {
                $this->db->query($sql, $params);
                $sent += count($chunk);
            } catch (\Throwable $e) {

                foreach ($chunk as $userId) {
                    try {
                        $this->add([
                            'type' => 'admin_broadcast',
                            'title' => $title,
                            'message' => $message,
                            'data' => ['is_html' => true],
                            'user_id' => $userId,
                            'created_by' => $createdBy,
                        ]);
                        $sent++;
                    } catch (\Throwable $inner) {
                    }
                }
            }
        }

        return $sent;
    }

    public function getBroadcastRecipients($scope = 'all', array $groupIds = [], $excludeAdmins = true) {
        $sql = "SELECT DISTINCT u.id FROM users u";
        $params = [];
        $where = [];

        if ($scope === 'groups') {
            $groupIds = array_filter(array_map('intval', $groupIds));
            if (empty($groupIds)) {
                return [];
            }
            $in = [];
            foreach ($groupIds as $index => $groupId) {
                $key = ':group_' . $index;
                $in[] = $key;
                $params[$key] = $groupId;
            }
            $sql .= " INNER JOIN users_groups ug ON ug.user_id = u.id";
            $where[] = "ug.group_id IN (" . implode(', ', $in) . ")";
        }

        if ($excludeAdmins) {
            $where[] = "u.is_admin = 0";
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        try {
            $rows = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            return [];
        }

        return array_map(function ($row) {
            return (int)$row['id'];
        }, $rows);
    }

    public function readAll($userId) {
        return $this->markAllAsRead($userId);
    }

    public function getNotificationById($id) {
        $sql = "SELECT * FROM notifications WHERE id = ?";
        return $this->db->fetch($sql, [$id]);
    }

}