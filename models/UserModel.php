<?php
/**
 * User Model
 */
class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT u.*, r.name AS role_name, r.label AS role_label
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = ? AND u.is_active = 1
             LIMIT 1"
        );
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT u.*, r.name AS role_name, r.label AS role_label
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->db->query(
                "SELECT u.id, u.first_name, u.last_name, u.email,
                        u.is_active, u.last_login,
                        u.role_id,
                        IFNULL(u.avatar, '') AS avatar,
                        r.name AS role_name, r.label AS role_label
                 FROM users u
                 JOIN roles r ON r.id = u.role_id
                 ORDER BY u.first_name, u.last_name"
            );
        } catch (PDOException $e) {
            $stmt = $this->db->query(
                "SELECT u.id, u.first_name, u.last_name, u.email,
                        u.is_active, u.last_login,
                        u.role_id,
                        '' AS avatar,
                        r.name AS role_name, r.label AS role_label
                 FROM users u
                 JOIN roles r ON r.id = u.role_id
                 ORDER BY u.first_name, u.last_name"
            );
        }
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (role_id, first_name, last_name, email, password_hash)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            Security::sanitizeInt($data['role_id']),
            Security::sanitizeString($data['first_name']),
            Security::sanitizeString($data['last_name']),
            Security::sanitizeEmail($data['email']),
            Security::hashPassword($data['password']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];

        foreach (['first_name','last_name','email','role_id','is_active'] as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "{$f} = ?";
                $params[] = $f === 'email'
                    ? Security::sanitizeEmail($data[$f])
                    : ($f === 'role_id' || $f === 'is_active'
                        ? Security::sanitizeInt($data[$f])
                        : Security::sanitizeString($data[$f]));
            }
        }

        if (!empty($data['password'])) {
            $fields[] = "password_hash = ?";
            $params[] = Security::hashPassword($data['password']);
        }

        if (!empty($data['avatar'])) {
            $fields[] = "avatar = ?";
            $params[] = $data['avatar'];
        }

        if (empty($fields)) return false;

        $params[] = $id;
        $stmt = $this->db->prepare(
            "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?"
        );
        return $stmt->execute($params);
    }

    public function updateLastLogin(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function getRoles(): array
    {
        return $this->db->query("SELECT * FROM roles ORDER BY id")->fetchAll();
    }
}