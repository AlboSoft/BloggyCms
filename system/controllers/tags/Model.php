<?php

class TagModel implements ModelAPI {

    use APIAware;

    protected $allowedAPIMethods = [
        'getAllPaginated',
        'getAll',
        'getFilteredTags',
        'getById',
        'getBySlug',
        'getForPost',
        'getPostsByTag',
        'searchByName'
    ];

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAllPaginated($page = 1, $perPage = 12, $orderBy = 'name') {
        $offset = ($page - 1) * $perPage;

        switch ($orderBy) {
            case 'posts_count':
                $orderClause = 'ORDER BY posts_count DESC, t.name ASC';
                break;
            case 'created_at':
                $orderClause = 'ORDER BY t.created_at DESC, t.name ASC';
                break;
            default:
                $orderClause = 'ORDER BY t.name ASC';
        }

        $sql = "SELECT t.*, COUNT(pt.post_id) as posts_count 
                FROM tags t 
                LEFT JOIN post_tags pt ON t.id = pt.tag_id 
                GROUP BY t.id 
                {$orderClause}
                LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

        $tags = $this->db->fetchAll($sql);

        $countSql = "SELECT COUNT(DISTINCT t.id) as total 
                    FROM tags t";
        $totalResult = $this->db->fetch($countSql);
        $total = $totalResult['total'];

        return [
            'tags' => $tags,
            'pagination' => [
                'current_page' => (int)$page,
                'per_page' => (int)$perPage,
                'total_items' => (int)$total,
                'total_pages' => ceil($total / $perPage)
            ]
        ];
    }

    public function getAll($orderBy = 'name') {
        switch ($orderBy) {
            case 'posts_count':
                $orderClause = 'ORDER BY posts_count DESC, t.name ASC';
                break;
            case 'created_at':
                $orderClause = 'ORDER BY t.created_at DESC, t.name ASC';
                break;
            default:
                $orderClause = 'ORDER BY t.name ASC';
        }

        $sql = "SELECT t.*, COUNT(pt.post_id) as posts_count 
                FROM tags t 
                LEFT JOIN post_tags pt ON t.id = pt.tag_id 
                GROUP BY t.id 
                {$orderClause}";

        return $this->db->fetchAll($sql);
    }

    public function getFilteredTags($minPosts = 1, $page = 1, $perPage = 12, $orderBy = 'name') {
        $offset = ($page - 1) * $perPage;

        switch ($orderBy) {
            case 'posts_count':
                $orderClause = 'ORDER BY posts_count DESC, t.name ASC';
                break;
            case 'created_at':
                $orderClause = 'ORDER BY t.created_at DESC, t.name ASC';
                break;
            default:
                $orderClause = 'ORDER BY t.name ASC';
        }

        $sql = "SELECT t.*, COUNT(pt.post_id) as posts_count 
                FROM tags t 
                LEFT JOIN post_tags pt ON t.id = pt.tag_id 
                GROUP BY t.id 
                HAVING posts_count >= ?
                {$orderClause}
                LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

        $tags = $this->db->fetchAll($sql, [$minPosts]);

        $countSql = "SELECT COUNT(*) as total FROM (
                        SELECT t.id, COUNT(pt.post_id) as posts_count 
                        FROM tags t 
                        LEFT JOIN post_tags pt ON t.id = pt.tag_id 
                        GROUP BY t.id 
                        HAVING posts_count >= ?
                    ) as filtered_tags";
        $totalResult = $this->db->fetch($countSql, [$minPosts]);
        $total = $totalResult['total'];

        $totalPosts = 0;
        try {
            $postsResult = $this->db->fetch(
                "SELECT COUNT(DISTINCT pt.post_id) as total
                 FROM post_tags pt
                 INNER JOIN (
                     SELECT t.id
                     FROM tags t
                     LEFT JOIN post_tags pt2 ON t.id = pt2.tag_id
                     GROUP BY t.id
                     HAVING COUNT(pt2.post_id) >= ?
                 ) filtered ON filtered.id = pt.tag_id",
                [$minPosts]
            );
            $totalPosts = (int)($postsResult['total'] ?? 0);
        } catch (\Throwable $e) {
            $totalPosts = 0;
        }

        $popularTag = null;
        try {
            $popularTag = $this->db->fetch(
                "SELECT t.id, t.name, t.slug, COUNT(pt.post_id) as posts_count
                 FROM tags t
                 LEFT JOIN post_tags pt ON t.id = pt.tag_id
                 GROUP BY t.id
                 HAVING posts_count >= ?
                 ORDER BY posts_count DESC, t.name ASC
                 LIMIT 1",
                [$minPosts]
            );
        } catch (\Throwable $e) {
            $popularTag = null;
        }

        return [
            'tags' => $tags,
            'total_posts' => $totalPosts,
            'popular_tag' => $popularTag,
            'pagination' => [
                'current_page' => (int)$page,
                'per_page' => (int)$perPage,
                'total_items' => (int)$total,
                'total_pages' => ceil($total / $perPage)
            ]
        ];
    }

    public function getById($id) {
        return $this->db->fetch("SELECT * FROM tags WHERE id = ?", [$id]);
    }

    public function getBySlug($slug) {
        return $this->db->fetch("SELECT * FROM tags WHERE slug = ?", [$slug]);
    }

    public function getForPost($post_id) {
        return $this->db->fetchAll(
            "SELECT t.* 
             FROM tags t 
             JOIN post_tags pt ON t.id = pt.tag_id 
             WHERE pt.post_id = ?",
            [$post_id]
        );
    }

    public function getForPosts(array $postIds) {
        if (empty($postIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($postIds), '?'));
        $rows = $this->db->fetchAll(
            "SELECT pt.post_id, t.*
             FROM tags t
             JOIN post_tags pt ON t.id = pt.tag_id
             WHERE pt.post_id IN ($placeholders)
             ORDER BY t.name ASC",
            $postIds
        );

        $map = [];
        foreach ($rows as $row) {
            $postId = (int)$row['post_id'];
            unset($row['post_id']);
            $map[$postId][] = $row;
        }

        return $map;
    }

    public function create($data) {
        $slug = $this->createUniqueSlug($data['name']);

        $sql = "INSERT INTO tags (name, slug, image, description) VALUES (?, ?, ?, ?)";
        $this->db->query($sql, [
            $data['name'],
            $slug,
            $data['image'] ?? null,
            $data['description'] ?? null
        ]);

        $tagId = $this->db->lastInsertId();

        Event::trigger('tag.created', [
            $tagId,
            $data['name'],
            $slug,
            $data
        ]);

        return $tagId;
    }

    public function update($id, $data) {

        $oldTag = $this->getById($id);

        if (!$oldTag) {
            throw new Exception('Тег не найден');
        }

        $slug = $this->createUniqueSlug($data['name'], $id);

        $sql = "UPDATE tags SET name = ?, slug = ?, image = ?, description = ? WHERE id = ?";

        $result = $this->db->query($sql, [
            $data['name'],
            $slug,
            $data['image'] ?? null,
            $data['description'] ?? null,
            $id
        ]);

        Event::trigger('tag.updated', [
            $id,
            $oldTag,
            $data
        ]);

        return $result;
    }

    public function delete($id) {

        $tag = $this->getById($id);

        if (!$tag) {
            throw new Exception('Тег не найден');
        }

        $this->db->query("DELETE FROM post_tags WHERE tag_id = ?", [$id]);

        $result = $this->db->query("DELETE FROM tags WHERE id = ?", [$id]);

        Event::trigger('tag.deleted', [
            $id,
            $tag['name'],
            $tag['slug']
        ]);

        return $result;
    }

    private function createUniqueSlug($name, $excludeId = null) {
        $baseSlug = $this->generateSlug($name);
        $slug = $baseSlug;
        $counter = 1;

        while ($this->isSlugExists($slug, $excludeId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function isNameExists($name, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM tags WHERE name = ?";
        $params = [$name];

        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return $result['count'] > 0;
    }

    public function createSlugFromName($name) {
        return $this->generateSlug($name);
    }

    public function getPostsByTag($tagId, $page = 1, $perPage = 10) {
        $offset = ($page - 1) * $perPage;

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
                ORDER BY p.created_at DESC
                LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

        $posts = $this->db->fetchAll($sql, [$tagId]);

        $countSql = "SELECT COUNT(DISTINCT p.id) as total
                    FROM posts p
                    LEFT JOIN post_tags pt ON p.id = pt.post_id
                    WHERE pt.tag_id = ? AND p.status = 'published'";

        $totalResult = $this->db->fetch($countSql, [$tagId]);
        $total = $totalResult['total'];

        return [
            'posts' => $posts,
            'total' => $total,
            'pages' => ceil($total / $perPage),
            'current_page' => $page
        ];
    }

    public function createWithSlug($name) {
        $slug = $this->createUniqueSlug($name);

        $sql = "INSERT INTO tags (name, slug) VALUES (?, ?)";
        $this->db->query($sql, [$name, $slug]);

        return $this->db->lastInsertId();
    }

    private function isSlugExists($slug, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM tags WHERE slug = ?";
        $params = [$slug];

        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return $result['count'] > 0;
    }

    private function generateSlug($string) {
        $converter = array(
            'а' => 'a',    'б' => 'b',    'в' => 'v',    'г' => 'g',    'д' => 'd',
            'е' => 'e',    'ё' => 'e',    'ж' => 'zh',   'з' => 'z',    'и' => 'i',
            'й' => 'y',    'к' => 'k',    'л' => 'l',    'м' => 'm',    'н' => 'n',
            'о' => 'o',    'п' => 'p',    'р' => 'r',    'с' => 's',    'т' => 't',
            'у' => 'u',    'ф' => 'f',    'х' => 'h',    'ц' => 'c',    'ч' => 'ch',
            'ш' => 'sh',   'щ' => 'sch',  'ь' => '',     'ы' => 'y',    'ъ' => '',
            'э' => 'e',    'ю' => 'yu',   'я' => 'ya',

            'А' => 'A',    'Б' => 'B',    'В' => 'V',    'Г' => 'G',    'Д' => 'D',
            'Е' => 'E',    'Ё' => 'E',    'Ж' => 'Zh',   'З' => 'Z',    'И' => 'I',
            'Й' => 'Y',    'К' => 'K',    'Л' => 'L',    'М' => 'M',    'Н' => 'N',
            'О' => 'O',    'П' => 'P',    'Р' => 'R',    'С' => 'S',    'Т' => 'T',
            'У' => 'U',    'Ф' => 'F',    'Х' => 'H',    'Ц' => 'C',    'Ч' => 'Ch',
            'Ш' => 'Sh',   'Щ' => 'Sch',  'Ь' => '',     'Ы' => 'Y',    'Ъ' => '',
            'Э' => 'E',    'Ю' => 'Yu',   'Я' => 'Ya'
        );

        $string = strtr($string, $converter);
        $slug = mb_strtolower($string, 'UTF-8');
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');

        return $slug;
    }

    public function searchByName($query, $limit = 10) {
        $limit = (int)$limit;

        $sql = "SELECT id, name, slug 
                FROM tags 
                WHERE name LIKE ? 
                ORDER BY name 
                LIMIT " . $limit;

        $result = $this->db->fetchAll($sql, ['%' . $query . '%']);
        return $result;
    }
}