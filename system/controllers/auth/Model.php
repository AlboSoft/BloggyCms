<?php
class User implements ModelAPI {

    use APIAware;

    protected $allowedAPIMethods = [
        'getById',
        'getByUsername',
        'authenticate',
        'authenticateByEmail',
        'getTotalCount',
        'getActiveUsers',
        'updatePassword'
    ];

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function authenticate($username, $password) {
        $user = $this->db->fetch("SELECT * FROM users WHERE username = ?", [$username]);

        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }

        $user['is_admin'] = (bool)($user['is_admin'] ?? false);

        return $user;
    }

    public function getById($id) {
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$id]);

        if ($user) {
            $user['display_name'] = $user['display_name'] ?? '';
            $user['bio'] = $user['bio'] ?? '';
            $user['website'] = $user['website'] ?? '';
            $user['avatar'] = $user['avatar'] ?? 'default.jpg';
            $user['status'] = $user['status'] ?? 'active';
        }

        return $user;
    }

    public function updatePassword($id, $currentPassword, $newPassword) {
        $user = $this->getById($id);

        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return false;
        }

        return $this->update($id, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }

    public function getAllWithFilters($status = null) {
        $sql = "SELECT * FROM users WHERE 1=1";
        $params = [];

        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function getByUsername($username) {
        return $this->db->fetch(
            "SELECT * FROM users WHERE username = ?",
            [$username]
        );
    }

    public function getByEmail($email) {
        return $this->db->fetch(
            "SELECT * FROM users WHERE email = ?",
            [$email]
        );
    }

    public function create($data) {
        $fields = [];
        $placeholders = [];
        $values = [];

        foreach ($data as $field => $value) {
            $fields[] = $field;
            $placeholders[] = '?';
            $values[] = $value;
        }

        $sql = "INSERT INTO users (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";

        $this->db->query($sql, $values);
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {

        if (method_exists($this->db, 'update')) {
            $validFields = ['display_name', 'email', 'website', 'bio', 'avatar', 'password', 'username', 'status'];
            $filteredData = array_intersect_key($data, array_flip($validFields));

            return $this->db->update('users', $filteredData, ['id' => $id]);
        } else {
            $fields = [];
            $values = [];

            foreach ($data as $field => $value) {
                $fields[] = "{$field} = ?";
                $values[] = $value;
            }

            $values[] = $id;

            $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
            return $this->db->query($sql, $values);
        }
    }

    public function delete($id) {
        return $this->db->query("DELETE FROM users WHERE id = ?", [$id]);
    }

    public function getTotalCount() {
        $result = $this->db->fetch("SELECT COUNT(*) as count FROM users");
        return $result['count'] ?? 0;
    }

    public function getAdmins() {
        return $this->db->fetchAll("SELECT * FROM users WHERE is_admin = 1 ORDER BY username");
    }

    public function getActiveUsers() {
        return $this->db->fetchAll("
            SELECT * FROM users 
            WHERE status = 'active' 
            ORDER BY created_at DESC
        ");
    }

    public function authenticateByEmail($email, $password) {
        $user = $this->db->fetch("SELECT * FROM users WHERE email = ?", [$email]);

        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }

        return $user;
    }

}