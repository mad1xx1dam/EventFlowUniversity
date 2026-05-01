<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\User;
use App\Models\UserRole;
use PDO;
use Exception;

class UserRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?User {
        $sql = "SELECT u.*, r.code as role_code 
                FROM users u 
                JOIN roles r ON u.role_id = r.id 
                WHERE u.email = :email LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $data = $stmt->fetch();
        
        return $data ? User::fromArray($data) : null;
    }

    public function create(User $user): User {
        $sql = "INSERT INTO users (name, email, password_hash, role_id, email_verified, enabled, created_at, updated_at) 
                VALUES (:name, :email, :password_hash, 
                       (SELECT id FROM roles WHERE code = :role_code), 
                       :email_verified, :enabled, NOW(), NOW())";
        
        $stmt = $this->db->prepare($sql);
        
        $success = $stmt->execute([
            'name' => $user->name,
            'email' => $user->email,
            'password_hash' => $user->password_hash,
            'role_code' => $user->role->value,
            'email_verified' => $user->email_verified ? 1 : 0,
            'enabled' => $user->enabled ? 1 : 0
        ]);

        if (!$success) {
            throw new Exception("ошибка при создании пользователя в базе данных");
        }

        $user->id = (int)$this->db->lastInsertId();
        return $user;
    }

    public function verifyEmail(int $userId): void {
        $stmt = $this->db->prepare("UPDATE users SET email_verified = 1 WHERE id = :id");
        $stmt->execute(['id' => $userId]);
    }

    public function getAll(): array {
        $sql = "SELECT u.*, r.code as role_code 
                FROM users u 
                JOIN roles r ON u.role_id = r.id 
                ORDER BY u.created_at DESC";
        $stmt = $this->db->query($sql);
        
        $users = [];
        foreach ($stmt->fetchAll() as $row) {
            $users[] = User::fromArray($row);
        }
        return $users;
    }

    public function updateRole(int $userId, string $roleCode): void {
        $stmt = $this->db->prepare("UPDATE users SET role_id = (SELECT id FROM roles WHERE code = :role_code) WHERE id = :id");
        $stmt->execute(['role_code' => $roleCode, 'id' => $userId]);
    }

    public function updateEnabled(int $userId, bool $enabled): void {
        $stmt = $this->db->prepare("UPDATE users SET enabled = :enabled WHERE id = :id");
        $stmt->execute(['enabled' => $enabled ? 1 : 0, 'id' => $userId]);
    }

    public function findById(int $id): ?User {
        $sql = "SELECT u.*, r.code as role_code 
                FROM users u JOIN roles r ON u.role_id = r.id 
                WHERE u.id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        return $data ? User::fromArray($data) : null;
    }
}