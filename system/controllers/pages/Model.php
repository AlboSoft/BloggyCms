<?php

class PageModel implements ModelAPI {

    use APIAware;

    protected $allowedAPIMethods = [
        'getAll',
        'getById',
        'getBySlug',
        'create',
        'update',
        'delete',
        'getBlocks',
        'createWithBlocks',
        'updateWithBlocks',
        'getStats',
        'search',
        'getRecent',
        'getAvailableParents',
        'getWithHierarchy',
        'hasChildren',
        'getAllDescendants',
        'getChildren'
    ];

    private $db;
    private $postBlockModel;

    public function __construct($db) {
        $this->db = $db;
        $this->postBlockModel = new PostBlockModel($db);
    }

    public function getAll() {
        return $this->db->fetchAll("SELECT * FROM pages ORDER BY title");
    }

    public function getById($id) {
        return $this->db->fetch("SELECT * FROM pages WHERE id = ?", [$id]);
    }

    public function getBySlug($slug) {
        return $this->db->fetch("SELECT * FROM pages WHERE slug = ?", [$slug]);
    }

    public function create($data) {
        $slug = !empty($data['slug'])
            ? $this->createUniqueSlug($data['slug'])
            : $this->createUniqueSlug($data['title']);

        $parentId = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;
        if ($parentId !== null) {
            $parent = $this->getById($parentId);
            if (!$parent) {
                $parentId = null;
            }
        }

        $sql = "INSERT INTO pages (parent_id, title, slug, status) VALUES (?, ?, ?, ?)";
        $this->db->query($sql, [
            $parentId,
            $data['title'],
            $slug,
            $data['status'] ?? 'draft'
        ]);

        $pageId = $this->db->lastInsertId();

        Event::trigger('page.created', [
            $pageId,
            $data['title'],
            $slug,
            $data
        ]);

        return $pageId;
    }

    public function update($id, $data) {

        $oldPage = $this->getById($id);

        if (!$oldPage) {
            throw new Exception('Страница не найдена');
        }

        $slug = !empty($data['slug'])
            ? $this->createUniqueSlug($data['slug'], $id)
            : $this->createUniqueSlug($data['title'], $id);

        if (array_key_exists('parent_id', $data)) {
            if ($data['parent_id'] === '' || $data['parent_id'] === null) {
                $parentId = null;
            } else {
                $parentId = (int)$data['parent_id'];

                if ($parentId == $id) {
                    $parentId = null;
                } else {

                    $descendants = $this->getAllDescendants($id);
                    if (in_array($parentId, $descendants)) {
                        $parentId = null;
                    }
                }
            }
        } else {
            $parentId = $oldPage['parent_id'] ?? null;
        }

        $sql = "UPDATE pages SET parent_id = ?, title = ?, slug = ?, status = ? WHERE id = ?";

        $result = $this->db->query($sql, [
            $parentId,
            $data['title'],
            $slug,
            $data['status'] ?? 'draft',
            $id
        ]);

        Event::trigger('page.updated', [
            $id,
            $oldPage,
            $data
        ]);

        return $result;
    }

    public function delete($id) {
        try {

            $page = $this->getById($id);

            if (!$page) {
                throw new Exception('Страница не найдена');
            }

            if ($this->hasChildren($id)) {
                throw new Exception(LANG_ACTION_PAGES_ADMINDELETE_HAS_CHILDREN);
            }

            $this->db->beginTransaction();

            $this->postBlockModel->deleteByPage($id);

            $this->db->query(
                "DELETE FROM field_values WHERE entity_type = 'page' AND entity_id = ?",
                [$id]
            );

            $result = $this->db->query("DELETE FROM pages WHERE id = ?", [$id]);

            $this->db->commit();

            Event::trigger('page.deleted', [
                $id,
                $page['title'],
                $page['slug']
            ]);

            return $result;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function createSlug($title) {

        $slug = mb_strtolower($title, 'UTF-8');

        $slug = $this->transliterate($slug);

        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);

        $slug = preg_replace('/-+/', '-', $slug);

        $slug = trim($slug, '-');

        return $slug;
    }

    private function createUniqueSlug($title, $excludeId = null) {
        $baseSlug = $this->createSlug($title);
        $slug = $baseSlug;
        $counter = 1;

        while ($this->isSlugExists($slug, $excludeId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function isSlugExists($slug, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM pages WHERE slug = ?";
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
            'э' => 'e',    'ю' => 'yu',   'я' => 'ya',

            'А' => 'A',    'Б' => 'B',    'В' => 'V',    'Г' => 'G',    'Д' => 'D',
            'Е' => 'E',    'Ё' => 'E',    'Ж' => 'Zh',   'З' => 'Z',    'И' => 'I',
            'Й' => 'Y',    'К' => 'K',    'Л' => 'L',    'М' => 'M',    'Н' => 'N',
            'О' => 'O',    'П' => 'P',    'Р' => 'R',    'С' => 'S',    'Т' => 'T',
            'У' => 'U',    'Ф' => 'F',    'Х' => 'H',    'Ц' => 'C',    'Ч' => 'Ch',
            'Ш' => 'Sh',   'Щ' => 'Sch',  'Ь' => '',     'Ы' => 'Y',    'Ъ' => '',
            'Э' => 'E',    'Ю' => 'Yu',   'Я' => 'Ya'
        );

        return strtr($string, $converter);
    }

    public function getBlocks($pageId) {
        return $this->postBlockModel->getByPage($pageId);
    }

    public function createWithBlocks($data, $blocks) {
        try {
            $pageId = $this->create($data);

            foreach ($blocks as $order => $block) {
                $this->postBlockModel->createForPage(
                    $pageId,
                    $block['type'],
                    $block['content'],
                    $block['settings'] ?? [],
                    $order
                );
            }

            return $pageId;
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function updateWithBlocks($pageId, $data, $blocks) {
        try {
            $this->update($pageId, $data);

            $this->postBlockModel->deleteByPage($pageId);

            foreach ($blocks as $order => $block) {
                $this->postBlockModel->createForPage(
                    $pageId,
                    $block['type'],
                    $block['content'],
                    $block['settings'] ?? [],
                    $order
                );
            }

            return true;
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function getStats() {
        return $this->db->fetch("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft
            FROM pages
        ");
    }

    public function search($query) {
        return $this->db->fetchAll("
            SELECT * FROM pages 
            WHERE title LIKE ? OR slug LIKE ?
            ORDER BY title
        ", ["%$query%", "%$query%"]);
    }

    public function getRecent($limit = 10) {
        return $this->db->fetchAll("
            SELECT * FROM pages 
            ORDER BY created_at DESC 
            LIMIT ?
        ", [$limit]);
    }

    public function getAvailableParents($excludeId = null) {
        $sql = "SELECT id, title, parent_id FROM pages";
        $params = [];

        if ($excludeId) {
            $sql .= " WHERE id != ?";
            $params[] = $excludeId;

            $descendants = $this->getAllDescendants($excludeId);
            if (!empty($descendants)) {
                $placeholders = implode(',', array_fill(0, count($descendants), '?'));
                $sql .= " AND id NOT IN ($placeholders)";
                $params = array_merge($params, $descendants);
            }
        }

        $sql .= " ORDER BY title ASC";
        $pages = $this->db->fetchAll($sql, $params);

        return $this->buildTree($pages);
    }

    public function getWithHierarchy() {
        $sql = "SELECT * FROM pages ORDER BY title ASC";
        $pages = $this->db->fetchAll($sql);

        return $this->buildTree($pages);
    }

    public function hasChildren($id) {
        $sql = "SELECT COUNT(*) as count FROM pages WHERE parent_id = ?";
        $result = $this->db->fetch($sql, [$id]);
        return (int)($result['count'] ?? 0) > 0;
    }

    public function getAllDescendants($id) {
        $descendants = [];
        $children = $this->getChildren($id);

        foreach ($children as $child) {
            $descendants[] = $child['id'];
            $descendants = array_merge($descendants, $this->getAllDescendants($child['id']));
        }

        return $descendants;
    }

    public function getChildren($parentId) {
        $sql = "SELECT * FROM pages WHERE parent_id = ? ORDER BY title ASC";
        return $this->db->fetchAll($sql, [$parentId]);
    }

    private function buildTree($pages) {
        $indexed = [];
        foreach ($pages as &$page) {
            $page['children'] = [];
            $indexed[$page['id']] = &$page;
        }

        $tree = [];
        foreach ($pages as &$page) {
            $parentId = $page['parent_id'] ?? null;
            if ($parentId && isset($indexed[$parentId])) {
                $indexed[$parentId]['children'][] = &$page;
            } else {
                $tree[] = &$page;
            }
        }

        return $tree;
    }
}