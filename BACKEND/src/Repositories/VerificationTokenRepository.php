<?php
namespace App\Repositories;

use App\Core\Database;
use PDO;

class VerificationTokenRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function create(int $userId, string $token, string $expiresAt): void {
        $sql = "INSERT INTO email_verification_tokens (user_id, token, expires_at, created_at) 
                VALUES (:user_id, :token, :expires_at, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'token' => $token,
            'expires_at' => $expiresAt
        ]);
    }

    public function findByToken(string $token): ?array {
        $stmt = $this->db->prepare("SELECT * FROM email_verification_tokens WHERE token = :token LIMIT 1");
        $stmt->execute(['token' => $token]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    public function markAsUsed(int $id): void {
        $stmt = $this->db->prepare("UPDATE email_verification_tokens SET used_at = NOW() WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }
}