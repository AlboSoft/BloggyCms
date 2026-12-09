<?php

class PostModel implements ModelAPI {
    use APIAware;

    protected $allowedAPIMethods = [
        'getAll',
        'getPublished',
        'getById',
        'getBySlug',
        'getLatest',
        'getPostTags',
        'hasUserLiked',
        'getLikesCount',
        'hasBookmark',
        'getBookmarksCount',
        'checkPostVisibility',
        'getPostsByCategory',
        'search',
        'getRelatedPosts',
        'getArchive'
    ];

    private $db;
    private $settings;
    private $fieldManager;

    public function __construct($db, Settings $settings = null) {
        $this->db = $db;
        $this->settings = $settings ?? new SettingsModel($db);
        $this->fieldManager = new FieldManager($db);
    }

    public function getAll($limit = null) {
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug,
                    u.username as author_name, u.display_name as author_display_name, u.avatar as author_avatar
                FROM posts p 
                LEFT JOIN categories c ON p.category_id = c.id 
                LEFT JOIN users u ON p.user_id = u.id
                ORDER BY p.created_at DESC";

        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }

        $posts = $this->db->fetchAll($sql);

        foreach ($posts as &$post) {
            $post['author_slug'] = $post['author_name'] ?? 'author';
            $post['allow_comments'] = $post['allow_comments'] ?? 1;
        }

        return $posts;
    }

    public function getById($id) {
        $post = $this->db->fetch(
            "SELECT p.*, c.name as category_name 
            FROM posts p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.id = ?",
            [$id]
        );

        if ($post) {
            $post['allow_comments'] = $post['allow_comments'] ?? 1;
            $post['is_adult'] = $post['is_adult'] ?? 0;
        }

        return $post;
    }

    public function getBySlug($slug) {
        $post = $this->db->fetch(
            "SELECT p.*, c.name as category_name, c.slug as category_slug, 
                    c.password_protected as category_password_protected, c.id as category_id,
                    u.username as author_name, u.display_name as author_display_name, 
                    u.avatar as author_avatar, u.bio as author_bio, u.website as author_website,
                    u.email as author_email, u.status as author_status,
                    u.created_at as author_created_at
            FROM posts p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN users u ON p.user_id = u.id
            WHERE p.slug = ? AND p.status = 'published'",
            [$slug]
        );

        if ($post) {
            $post['author_slug'] = $post['author_name'] ?? 'author';
            $post['author_bio'] = $post['author_bio'] ?? '';
            $post['author_website'] = $post['author_website'] ?? '';
            $post['allow_comments'] = $post['allow_comments'] ?? 1;
        }

        return $post;
    }

    public function getPostTags($post_id) {
        return $this->db->fetchAll(
            "SELECT t.* 
             FROM tags t 
             JOIN post_tags pt ON t.id = pt.tag_id 
             WHERE pt.post_id = ?",
            [$post_id]
        );
    }

    public function create($data) {
        try {
            $sql = "INSERT INTO posts (
                title, 
                short_description,
                slug, 
                category_id, 
                user_id, 
                status, 
                featured_image,
                show_cover_in_list,
                show_cover_in_post,
                meta_description,
                seo_title,
                meta_keywords,
                password_protected,
                password,
                show_to_groups,
                hide_from_groups,
                allow_comments,
                is_adult,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $this->db->query($sql, [
                $data['title'],
                $data['short_description'] ?? null,
                $data['slug'],
                $data['category_id'],
                $data['user_id'],
                $data['status'] ?? 'draft',
                $data['featured_image'] ?? null,
                $data['show_cover_in_list'] ?? 1,
                $data['show_cover_in_post'] ?? 1,
                $data['meta_description'] ?? null,
                $data['seo_title'] ?? null,
                $data['meta_keywords'] ?? null,
                $data['password_protected'] ?? 0,
                $data['password'] ?? null,
                $data['show_to_groups'] ?? null,
                $data['hide_from_groups'] ?? null,
                $data['allow_comments'] ?? 1,
                $data['is_adult'] ?? 0,
                $data['created_at'] ?? date('Y-m-d H:i:s')
            ]);

            $postId = $this->db->lastInsertId();

            Event::trigger('post.created', [
                $postId,
                $data
            ]);

            return $postId;
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function update($id, $data) {
        try {

            $oldPost = $this->getById($id);

            if (!$oldPost) {
                throw new Exception('Пост не найден');
            }

            $updates = [];
            $params = [];

            $allowedFields = [
                'title', 'short_description', 'slug', 'category_id', 'status', 'featured_image',
                'show_cover_in_list', 'show_cover_in_post',
                'meta_description', 'seo_title', 'password_protected', 'password',
                'show_to_groups', 'hide_from_groups', 'allow_comments', 'is_adult', 'created_at',
                'moderation_reason', 'moderated_by', 'moderated_at'
            ];

            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updates[] = "{$field} = ?";
                    $params[] = $data[$field];
                }
            }

            $updates[] = "updated_at = CURRENT_TIMESTAMP";

            if (empty($updates)) {
                throw new Exception('Нет данных для обновления');
            }

            $params[] = $id;

            $sql = "UPDATE posts SET " . implode(', ', $updates) . " WHERE id = ?";

            $result = $this->db->query($sql, $params);

            Event::trigger('post.updated', [
                $id,
                $oldPost,
                $data
            ]);

            if (isset($data['status']) && $data['status'] != $oldPost['status']) {
                Event::trigger('post.status_changed', [
                    $id,
                    $oldPost['status'],
                    $data['status']
                ]);
            }

            return $result;
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function delete($id) {
        try {

            $post = $this->getById($id);

            if (!$post) {
                throw new Exception('Пост не найден');
            }

            $this->db->beginTransaction();
            $this->db->query("DELETE FROM post_blocks WHERE post_id = ?", [$id]);
            $this->db->query("DELETE FROM post_likes WHERE post_id = ?", [$id]);
            try {
                $this->db->query("DELETE FROM post_reactions WHERE post_id = ?", [$id]);
            } catch (\Throwable $e) {}
            $this->db->query("DELETE FROM bookmarks WHERE post_id = ?", [$id]);
            $this->db->query("DELETE FROM comments WHERE post_id = ?", [$id]);
            $this->db->query("DELETE FROM post_tags WHERE post_id = ?", [$id]);
            $this->db->query("DELETE FROM field_values WHERE entity_type = 'post' AND entity_id = ?", [$id]);
            $result = $this->db->query("DELETE FROM posts WHERE id = ?", [$id]);
            $this->db->commit();

            Event::trigger('post.deleted', [
                $id,
                $post['title'],
                $post['slug']
            ]);

            return $result;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function createSlug($title, $excludeId = null) {
        $baseSlug = $this->transliterate(mb_strtolower($title));
        $slug = $baseSlug;
        $counter = 1;

        while ($this->isSlugExists($slug, $excludeId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function isSlugExists($slug, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM posts WHERE slug = ?";
        $params = [$slug];

        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return $result['count'] > 0;
    }

    private function transliterate($string) {
        $converter = array(
            'а' => 'a',    'б' => 'b',    'в' => 'v',    'г' => 'g',    'д' => 'd',
            'е' => 'e',    'ё' => 'e',    'ж' => 'zh',   'з' => 'z',    'и' => 'i',
            'й' => 'y',    'к' => 'k',    'л' => 'l',    'м' => 'm',    'н' => 'n',
            'о' => 'o',    'п' => 'p',    'р' => 'r',    'с' => 's',    'т' => 't',
            'у' => 'u',    'ф' => 'f',    'х' => 'h',    'ц' => 'c',    'ч' => 'ch',
            'ш' => 'sh',   'щ' => 'sch',  'ь' => '',     'ы' => 'y',    'ъ' => '',
            'э' => 'e',    'ю' => 'yu',   'я' => 'ya'
        );

        $string = strtr($string, $converter);
        $string = preg_replace('/[^a-z0-9-]/', '-', $string);
        $string = preg_replace('/-+/', '-', $string);
        $string = trim($string, '-');

        return $string;
    }

    public function getAllPaginated($page = 1, $perPage = null, $userGroups = []) {
        $page = (int)$page;

        if ($perPage === null) {
            $blogSettings = $this->settings->get('blog') ?? [];
            $perPage = isset($blogSettings['posts_per_page']) ? (int)$blogSettings['posts_per_page'] : 15;
        } else {
            $perPage = (int)$perPage;
        }

        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

        if (!$isAdmin) {
            if (empty($userGroups)) {
                $userGroups = ['guest'];
            }

            $showCondition = "(p.show_to_groups IS NULL OR p.show_to_groups = '' OR p.show_to_groups = '[]' OR p.show_to_groups = '[\"\"]'";
            $hideCondition = "(p.hide_from_groups IS NULL OR p.hide_from_groups = '' OR p.hide_from_groups = '[]' OR p.hide_from_groups = '[\"\"]'";

            foreach ($userGroups as $groupId) {
                $showCondition .= " OR JSON_CONTAINS(p.show_to_groups, ?)";
                $hideCondition .= " AND NOT JSON_CONTAINS(p.hide_from_groups, ?)";
            }
            $showCondition .= ")";
            $hideCondition .= ")";

            $visibilityCondition = "AND {$showCondition} AND {$hideCondition}";

            $params = [];
            foreach ($userGroups as $groupId) {
                $params[] = json_encode($groupId);
                $params[] = json_encode($groupId);
            }

            $countSql = "
                SELECT COUNT(DISTINCT p.id) as total
                FROM posts p
                WHERE p.status = 'published'
                {$visibilityCondition}";

            $totalResult = $this->db->fetch($countSql, $params);
            $totalPosts = (int)($totalResult['total'] ?? 0);

            $sql = "
                SELECT 
                    p.*, 
                    c.name as category_name, 
                    c.slug as category_slug,
                    u.username as author_name,
                    u.display_name as author_display_name,
                    u.avatar as author_avatar,
                    GROUP_CONCAT(
                        CONCAT(t.name, ':::', t.slug) 
                        SEPARATOR '|||'
                    ) as tag_data
                FROM posts p 
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN users u ON p.user_id = u.id
                LEFT JOIN post_tags pt ON p.id = pt.post_id
                LEFT JOIN tags t ON pt.tag_id = t.id
                WHERE p.status = 'published'
                {$visibilityCondition}
                GROUP BY p.id
                ORDER BY p.created_at DESC
                LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

            $posts = $this->db->fetchAll($sql, $params);

        } else {
            $countSql = "SELECT COUNT(*) as total FROM posts WHERE status = 'published'";
            $totalResult = $this->db->fetch($countSql);
            $totalPosts = (int)($totalResult['total'] ?? 0);

            $sql = "
                SELECT 
                    p.*, 
                    c.name as category_name, 
                    c.slug as category_slug,
                    u.username as author_name,
                    u.display_name as author_display_name,
                    u.avatar as author_avatar,
                    GROUP_CONCAT(
                        CONCAT(t.name, ':::', t.slug) 
                        SEPARATOR '|||'
                    ) as tag_data
                FROM posts p 
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN users u ON p.user_id = u.id
                LEFT JOIN post_tags pt ON p.id = pt.post_id
                LEFT JOIN tags t ON pt.tag_id = t.id
                WHERE p.status = 'published'
                GROUP BY p.id
                ORDER BY p.created_at DESC
                LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

            $posts = $this->db->fetchAll($sql);
        }

        foreach ($posts as &$post) {
            $tags = [];
            if (!empty($post['tag_data'])) {
                $tagItems = explode('|||', $post['tag_data']);
                foreach ($tagItems as $tagItem) {
                    if (strpos($tagItem, ':::') !== false) {
                        list($name, $slug) = explode(':::', $tagItem);
                        $tags[] = [
                            'name' => $name,
                            'slug' => $slug
                        ];
                    }
                }
            }
            $post['tags'] = $tags;
            unset($post['tag_data']);

            $post['author_slug'] = $post['author_name'] ?? 'author';
        }

        return [
            'posts' => $posts,
            'total' => $totalPosts,
            'pages' => $totalPosts > 0 ? ceil($totalPosts / $perPage) : 1,
            'current_page' => $page
        ];
    }

    public function getCommentsCountForPosts(array $postIds) {
        if (empty($postIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($postIds), '?'));
        $sql = "SELECT post_id, COUNT(*) as count 
                FROM comments 
                WHERE post_id IN ($placeholders) 
                AND status = 'approved'
                GROUP BY post_id";

        $result = $this->db->fetchAll($sql, $postIds);

        $counts = [];
        foreach ($result as $row) {
            $counts[$row['post_id']] = (int)$row['count'];
        }

        return $counts;
    }

    public function getCommentsCountByPost($postId) {
        $sql = "SELECT COUNT(*) as count FROM comments 
                WHERE post_id = ? AND status = 'approved'";

        $result = $this->db->fetch($sql, [$postId]);
        return $result['count'] ?? 0;
    }

    private function buildVisibilityCondition($userGroups = []) {
        $conditions = [];
        $params = [];

        if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
            return ['where' => '', 'params' => []];
        }

        if (empty($userGroups)) {
            $userGroups = ['guest'];
        } else {
            $userGroups = array_unique($userGroups);
        }

        $showCondition = "(";
        $showCondition .= "show_to_groups IS NULL OR show_to_groups = '' OR show_to_groups = '[]' OR show_to_groups = '[\"\"]'";

        if (!empty($userGroups)) {
            foreach ($userGroups as $groupId) {
                $showCondition .= " OR JSON_CONTAINS(show_to_groups, ?)";
                $params[] = json_encode($groupId);
            }
        }
        $showCondition .= ")";

        $hideCondition = "(";
        $hideCondition .= "hide_from_groups IS NULL OR hide_from_groups = '' OR hide_from_groups = '[]' OR hide_from_groups = '[\"\"]'";

        if (!empty($userGroups)) {
            foreach ($userGroups as $groupId) {
                $hideCondition .= " AND NOT JSON_CONTAINS(hide_from_groups, ?)";
                $params[] = json_encode($groupId);
            }
        }
        $hideCondition .= ")";

        $where = "AND (" . $showCondition . " AND " . $hideCondition . ")";

        return ['where' => $where, 'params' => $params];
    }

    public function checkPassword($postId, $password) {
        $post = $this->getById($postId);

        if (!$post || !$post['password_protected']) {
            return true;
        }

        if (!isset($post['password']) || strlen($post['password']) < 32) {
            return false;
        }

        return password_verify($password, $post['password']);
    }

    public function getViews($postId) {
        $post = $this->getById($postId);
        return $post ? $post['views'] : 0;
    }

    public function checkAdultAccess($postId) {
        $post = $this->getById($postId);

        if (!$post || !$post['is_adult']) {
            return true;
        }

        $settingsModel = new SettingsModel($this->db);
        $settings = $settingsModel->get('controller_posts');
        $action = $settings['adult_content_action'] ?? 'none';

        switch ($action) {
            case 'none':
                return true;

            case 'redirect_login':
                return isset($_SESSION['user_id']);

            case 'age_check':
                $minAge = (int)($settings['adult_min_age'] ?? 18);
                $rememberDecision = $settings['adult_remember_decision'] ?? true;

                if ($rememberDecision && isset($_SESSION['adult_verified']) && $_SESSION['adult_verified'] === true) {
                    return true;
                }

                if (isset($_SESSION['adult_verified_post_' . $postId]) && $_SESSION['adult_verified_post_' . $postId] === true) {
                    return true;
                }

                return false;

            default:
                return true;
        }
    }

    public function hasPostView($postId) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $key = 'viewed_posts';
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }

        return in_array($postId, $_SESSION[$key]);
    }

    public function markPostViewed($postId) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $key = 'viewed_posts';
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }

        if (!in_array($postId, $_SESSION[$key])) {
            $_SESSION[$key][] = $postId;
        }
    }

    public function incrementUniqueViews($postId) {
        if ($this->hasPostView($postId)) {
            return false;
        }

        $this->db->query(
            "UPDATE posts SET views = views + 1 WHERE id = ?",
            [$postId]
        );

        $this->markPostViewed($postId);
        return true;
    }

    public function getRating($postId): int {
        $result = $this->db->fetch(
            "SELECT likes_count FROM posts WHERE id = ?",
            [$postId]
        );
        return $result ? (int)$result['likes_count'] : 0;
    }

    public function getUserVote($postId, $ipAddress): ?int {
        return null;
    }

    public function processContent($content) {
        $htmlBlocks = $this->db->fetchAll("SELECT slug, content FROM html_blocks");
        $recentPosts = $this->getAll(10);

        return process_shortcodes($content, $recentPosts, $htmlBlocks);
    }

    public function createWithBlocks($data, $blocks) {
        try {
            $postId = $this->create($data);

            $postBlockModel = new PostBlock($this->db);
            foreach ($blocks as $order => $block) {
                $postBlockModel->create($postId, $block['type'], $block['content'], $order);
            }

            return $postId;
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function getCustomFields($postId) {
        return $this->fieldManager->getFieldsForEntity('post', $postId);
    }

    public function saveCustomFields($postId, $fieldData) {
        foreach ($fieldData as $fieldId => $value) {
            $this->fieldManager->saveFieldValue($fieldId, 'post', $postId, $value);
        }
    }

    public function getFieldValue($postId, $fieldSystemName) {
        return $this->fieldManager->getFieldValue('post', $postId, $fieldSystemName);
    }

    public function getAllWithFilters($categoryId = null, $status = null, $createMode = null, $createDate = null, $createDateFrom = null, $createDateTo = null) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM posts p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE 1=1";

        $params = [];

        if ($categoryId) {
            $sql .= " AND p.category_id = ?";
            $params[] = $categoryId;
        }

        if ($status) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }

        if (!empty($createMode)) {
            if ($createMode === 'day' && !empty($createDate)) {
                $sql .= " AND DATE(p.created_at) = ?";
                $params[] = $createDate;
            } elseif ($createMode === 'period') {
                if (!empty($createDateFrom)) {
                    $sql .= " AND DATE(p.created_at) >= ?";
                    $params[] = $createDateFrom;
                }
                if (!empty($createDateTo)) {
                    $sql .= " AND DATE(p.created_at) <= ?";
                    $params[] = $createDateTo;
                }
            }
        }

        $sql .= " ORDER BY p.created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function getByUserId($userId) {
        return $this->db->fetchAll(
            "SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM posts p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.user_id = ? 
            ORDER BY p.created_at DESC",
            [$userId]
        );
    }

    public function moderate($postId, $status, $reason = null, $moderatedBy = null) {
        if (!in_array($status, ['published', 'rejected', 'pending', 'draft'], true)) {
            return false;
        }

        $result = $this->db->query(
            "UPDATE posts
             SET status = ?, moderation_reason = ?, moderated_by = ?, moderated_at = NOW(), updated_at = CURRENT_TIMESTAMP
             WHERE id = ?",
            [$status, $reason, $moderatedBy !== null ? (int)$moderatedBy : null, (int)$postId]
        );

        if ($result !== false) {
            Event::trigger('post.moderated', [$postId, $status, $reason]);
        }

        return $result !== false;
    }

    public function getPendingPosts($limit = 100) {
        return $this->db->fetchAll(
            "SELECT p.*, c.name AS category_name, u.username, u.display_name
             FROM posts p
             LEFT JOIN categories c ON p.category_id = c.id
             LEFT JOIN users u ON p.user_id = u.id
             WHERE p.status = 'pending'
             ORDER BY p.updated_at DESC, p.created_at DESC
             LIMIT " . (int)$limit
        );
    }

    public function getPendingCount() {
        return (int)$this->db->fetchValue("SELECT COUNT(*) FROM posts WHERE status = 'pending'");
    }

    public function getPublishedByUserId($userId) {
        return $this->db->fetchAll(
            "SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM posts p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.user_id = ? AND p.status = 'published'
            ORDER BY p.created_at DESC",
            [$userId]
        );
    }

    public function getPostsByTag($tagId, $page = 1, $perPage = 10, $userGroups = []) {
        $offset = ($page - 1) * $perPage;

        $visibilityCondition = $this->buildVisibilityCondition($userGroups);

        $sql = "SELECT DISTINCT p.*, 
                        c.name as category_name,
                        c.slug as category_slug,
                        u.username as author_username,
                        u.display_name as author_display_name
                FROM posts p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN users u ON p.user_id = u.id
                LEFT JOIN post_tags pt ON p.id = pt.post_id
                WHERE pt.tag_id = ? 
                AND p.status = 'published'
                {$visibilityCondition['where']}
                ORDER BY p.created_at DESC
                LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

        $params = array_merge([$tagId], $visibilityCondition['params']);
        $posts = $this->db->fetchAll($sql, $params);

        $countSql = "SELECT COUNT(DISTINCT p.id) as total
                    FROM posts p
                    LEFT JOIN post_tags pt ON p.id = pt.post_id
                    WHERE pt.tag_id = ? 
                    AND p.status = 'published'
                    {$visibilityCondition['where']}";

        $totalResult = $this->db->fetch($countSql, $params);
        $total = $totalResult['total'];

        return [
            'posts' => $posts,
            'total' => $total,
            'pages' => ceil($total / $perPage),
            'current_page' => $page
        ];
    }

    public function getAdminStats() {
        $stats = $this->db->fetchAll("
            SELECT 
                status,
                COUNT(*) as count
            FROM posts 
            GROUP BY status
        ");

        $total = $this->db->fetch("SELECT COUNT(*) as total FROM posts");

        return [
            'by_status' => $stats,
            'total' => $total['total'] ?? 0
        ];
    }

    public function getForRss($limit = 20) {
        return $this->db->fetchAll("
            SELECT 
                p.*,
                c.name as category_name,
                c.slug as category_slug,
                u.username as author_name
            FROM posts p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN users u ON p.user_id = u.id
            WHERE p.status = 'published'
            ORDER BY p.created_at DESC
            LIMIT ?
        ", [$limit]);
    }

    public function search($query, $page = 1, $perPage = 10) {
        $offset = ($page - 1) * $perPage;
        $searchTerm = "%{$query}%";

        $posts = $this->db->fetchAll("
            SELECT 
                p.*,
                c.name as category_name,
                c.slug as category_slug,
                MATCH(p.title, p.content) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance
            FROM posts p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE (p.title LIKE ? OR p.content LIKE ?) 
            AND p.status = 'published'
            ORDER BY relevance DESC, p.created_at DESC
            LIMIT ? OFFSET ?
        ", [$query, $searchTerm, $searchTerm, $perPage, $offset]);

        $total = $this->db->fetch("
            SELECT COUNT(*) as total 
            FROM posts 
            WHERE (title LIKE ? OR content LIKE ?) 
            AND status = 'published'
        ", [$searchTerm, $searchTerm]);

        return [
            'posts' => $posts,
            'total' => $total['total'] ?? 0,
            'pages' => ceil(($total['total'] ?? 0) / $perPage),
            'current_page' => $page
        ];
    }

    public function getRelatedPosts($postId, $limit = 5) {
        return $this->db->fetchAll("
            SELECT DISTINCT p.*, c.name as category_name, c.slug as category_slug
            FROM posts p
            LEFT JOIN categories c ON p.category_id = c.id
            INNER JOIN post_tags pt ON p.id = pt.post_id
            WHERE pt.tag_id IN (
                SELECT tag_id FROM post_tags WHERE post_id = ?
            )
            AND p.id != ?
            AND p.status = 'published'
            ORDER BY p.created_at DESC
            LIMIT ?
        ", [$postId, $postId, $limit]);
    }

    public function getArchive() {
        return $this->db->fetchAll("
            SELECT 
                YEAR(created_at) as year,
                MONTH(created_at) as month,
                COUNT(*) as post_count
            FROM posts 
            WHERE status = 'published'
            GROUP BY YEAR(created_at), MONTH(created_at)
            ORDER BY year DESC, month DESC
        ");
    }

    public function getPostsByArchive($year, $month) {
        $year = (int)$year;
        $month = (int)$month;

        $posts = $this->db->fetchAll("
            SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM posts p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE YEAR(p.created_at) = ? 
            AND MONTH(p.created_at) = ?
            AND p.status = 'published'
            ORDER BY p.created_at DESC
        ", [$year, $month]);

        return $posts;
    }

    public function checkPostVisibility($postId, $userGroups = []) {
        $post = $this->getById($postId);

        if (!$post) {
            return false;
        }

        if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
            return true;
        }

        if (empty($userGroups)) {
            $userGroups = ['guest'];
        }

        $userGroups = array_map('strval', $userGroups);

        $showToGroups = [];
        $hideFromGroups = [];

        if (!empty($post['show_to_groups']) && $post['show_to_groups'] !== '[]' && $post['show_to_groups'] !== '[""]') {
            $decoded = json_decode($post['show_to_groups'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $showToGroups = array_filter($decoded, function($value) {
                    return !empty($value);
                });
            }
        }

        if (!empty($post['hide_from_groups']) && $post['hide_from_groups'] !== '[]' && $post['hide_from_groups'] !== '[""]') {
            $decoded = json_decode($post['hide_from_groups'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $hideFromGroups = array_filter($decoded, function($value) {
                    return !empty($value);
                });
            }
        }

        if (!empty($showToGroups)) {
            $intersection = array_intersect($showToGroups, $userGroups);
            if (empty($intersection)) {
                return false;
            }
        }

        if (!empty($hideFromGroups)) {
            $intersection = array_intersect($hideFromGroups, $userGroups);
            if (!empty($intersection)) {
                return false;
            }
        }

        return true;
    }

    public function hasUserLiked($postId, $userId): bool {
        $like = $this->db->fetch(
            "SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        return !empty($like);
    }

    public function toggleLike($postId, $userId): array {
        try {
            $hasLiked = $this->hasUserLiked($postId, $userId);

            if ($hasLiked) {
                $this->db->query(
                    "DELETE FROM post_likes WHERE post_id = ? AND user_id = ?",
                    [$postId, $userId]
                );

                $this->db->query(
                    "UPDATE posts SET likes_count = GREATEST(likes_count - 1, 0) WHERE id = ?",
                    [$postId]
                );

                return [
                    'liked' => false,
                    'likes_count' => $this->getRating($postId)
                ];
            } else {
                $this->db->query(
                    "INSERT INTO post_likes (post_id, user_id, created_at) VALUES (?, ?, NOW())",
                    [$postId, $userId]
                );

                $this->db->query(
                    "UPDATE posts SET likes_count = likes_count + 1 WHERE id = ?",
                    [$postId]
                );

                return [
                    'liked' => true,
                    'likes_count' => $this->getRating($postId)
                ];
            }
        } catch (Exception $e) {
            throw new Exception('Ошибка при обработке лайка: ' . $e->getMessage());
        }
    }

    public function getLikesCount($postId): int {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM post_likes WHERE post_id = ?",
            [$postId]
        );
        return (int)($result['count'] ?? 0);
    }

    public function ensureReactionsTable(): bool {
        static $ensured = null;
        if ($ensured !== null) {
            return $ensured;
        }

        try {
            $this->db->query(
                "CREATE TABLE IF NOT EXISTS post_reactions (
                    id INT NOT NULL AUTO_INCREMENT,
                    post_id INT NOT NULL,
                    actor_key VARCHAR(64) NOT NULL,
                    user_id INT DEFAULT NULL,
                    reaction VARCHAR(64) COLLATE utf8mb4_bin NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uniq_post_actor (post_id, actor_key),
                    KEY idx_post_reactions_post (post_id),
                    KEY idx_post_reactions_reaction (reaction)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $ensured = true;
        } catch (\Throwable $e) {
            $ensured = false;
        }

        return $ensured;
    }

    public function getReactionsSummary($postId): array {
        if (!$this->ensureReactionsTable()) {
            return [];
        }

        try {
            $rows = $this->db->fetchAll(

                "SELECT reaction, COUNT(*) AS total FROM post_reactions WHERE post_id = ? GROUP BY reaction COLLATE utf8mb4_bin",
                [(int)$postId]
            );
        } catch (\Throwable $e) {
            return [];
        }

        $summary = [];
        foreach ($rows as $row) {
            if (!isset($row['reaction'])) {
                continue;
            }
            $summary[(string)$row['reaction']] = (int)$row['total'];
        }

        return $summary;
    }

    public function getActorReaction($postId, $actorKey): ?string {
        if (!$this->ensureReactionsTable() || $actorKey === '') {
            return null;
        }

        try {
            $row = $this->db->fetch(
                "SELECT reaction FROM post_reactions WHERE post_id = ? AND actor_key = ? LIMIT 1",
                [(int)$postId, (string)$actorKey]
            );
        } catch (\Throwable $e) {
            return null;
        }

        return !empty($row['reaction']) ? (string)$row['reaction'] : null;
    }

    public function toggleReaction($postId, $reaction, $actorKey, $userId = null): array {
        if (!$this->ensureReactionsTable()) {
            throw new Exception(defined('LANG_ACTION_POSTS_REACTION_TABLE_ERROR') ? LANG_ACTION_POSTS_REACTION_TABLE_ERROR : 'Reactions table is not available');
        }

        $postId = (int)$postId;
        $actorKey = (string)$actorKey;

        $current = $this->getActorReaction($postId, $actorKey);

        if ($current !== null && $current === $reaction) {
            $this->db->query(
                "DELETE FROM post_reactions WHERE post_id = ? AND actor_key = ?",
                [$postId, $actorKey]
            );
            $active = null;
        } elseif ($current !== null) {
            $this->db->query(
                "UPDATE post_reactions SET reaction = ?, created_at = NOW() WHERE post_id = ? AND actor_key = ?",
                [$reaction, $postId, $actorKey]
            );
            $active = $reaction;
        } else {
            $this->db->query(
                "INSERT INTO post_reactions (post_id, actor_key, user_id, reaction, created_at) VALUES (?, ?, ?, ?, NOW())",
                [$postId, $actorKey, $userId !== null ? (int)$userId : null, $reaction]
            );
            $active = $reaction;
        }

        return [
            'active' => $active,
            'summary' => $this->getReactionsSummary($postId)
        ];
    }

    public function deleteReactions($postId): void {
        if (!$this->ensureReactionsTable()) {
            return;
        }

        try {
            $this->db->query("DELETE FROM post_reactions WHERE post_id = ?", [(int)$postId]);
        } catch (\Throwable $e) {}
    }

    public function hasBookmark($postId, $userId): bool {
        $bookmark = $this->db->fetch(
            "SELECT id FROM bookmarks WHERE post_id = ? AND user_id = ?",
            [$postId, $userId]
        );
        return !empty($bookmark);
    }

    public function toggleBookmark($postId, $userId): array {
        try {
            $hasBookmark = $this->hasBookmark($postId, $userId);

            if ($hasBookmark) {
                $this->db->query(
                    "DELETE FROM bookmarks WHERE post_id = ? AND user_id = ?",
                    [$postId, $userId]
                );

                return [
                    'bookmarked' => false,
                    'message' => 'Пост удален из закладок'
                ];
            } else {
                $this->db->query(
                    "INSERT INTO bookmarks (post_id, user_id, created_at) VALUES (?, ?, NOW())",
                    [$postId, $userId]
                );

                return [
                    'bookmarked' => true,
                    'message' => 'Пост добавлен в закладки'
                ];
            }
        } catch (Exception $e) {
            throw new Exception('Ошибка при обработке закладки: ' . $e->getMessage());
        }
    }

    public function getUserBookmarks($userId, $page = 1, $perPage = 10) {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug,
                        b.created_at as bookmarked_at
                FROM bookmarks b
                JOIN posts p ON b.post_id = p.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE b.user_id = ? AND p.status = 'published'
                ORDER BY b.created_at DESC
                LIMIT ? OFFSET ?";

        $posts = $this->db->fetchAll($sql, [$userId, $perPage, $offset]);

        $total = $this->db->fetch(
            "SELECT COUNT(*) as total 
            FROM bookmarks b
            JOIN posts p ON b.post_id = p.id
            WHERE b.user_id = ? AND p.status = 'published'",
            [$userId]
        );

        return [
            'posts' => $posts,
            'total' => $total['total'] ?? 0,
            'pages' => ceil(($total['total'] ?? 0) / $perPage),
            'current_page' => $page
        ];
    }

    public function getBookmarksCount($userId): int {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM bookmarks WHERE user_id = ?",
            [$userId]
        );
        return (int)($result['count'] ?? 0);
    }

    public function getPublished($limit = null) {
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug,
                    u.username as author_name, u.display_name as author_display_name,
                    u.avatar as author_avatar
                FROM posts p 
                LEFT JOIN categories c ON p.category_id = c.id 
                LEFT JOIN users u ON p.user_id = u.id
                WHERE p.status = 'published'
                ORDER BY p.created_at DESC";

        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }

        return $this->db->fetchAll($sql);
    }

}