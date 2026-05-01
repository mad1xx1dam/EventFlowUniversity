<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\EventGuest;
use PDO;

class GuestRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function create(EventGuest $guest): void {
        $sql = "INSERT INTO event_guests (event_id, registered_user_id, guest_email, guest_token, rsvp_status, invited_at) 
                VALUES (:event_id, :user_id, :email, :token, :status, NOW())
                ON DUPLICATE KEY UPDATE 
                    token_active = 1, 
                    guest_token = VALUES(guest_token), 
                    invited_at = NOW()";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'event_id' => $guest->event_id,
            'user_id' => $guest->registered_user_id,
            'email' => $guest->guest_email,
            'token' => $guest->guest_token,
            'status' => $guest->rsvp_status->value
        ]);
    }

    public function findByToken(string $token): ?EventGuest {
        $stmt = $this->db->prepare("SELECT * FROM event_guests WHERE guest_token = :token AND token_active = 1 LIMIT 1");
        $stmt->execute(['token' => $token]);
        $data = $stmt->fetch();
        
        return $data ? EventGuest::fromArray($data) : null;
    }

    public function updateRsvp(int $id, string $status): void {
        $sql = "UPDATE event_guests 
                SET rsvp_status = :status, responded_at = NOW() 
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }

    public function getRsvpStats(int $eventId): array {
        $sql = "SELECT rsvp_status, COUNT(id) as count 
                FROM event_guests 
                WHERE event_id = :event_id AND token_active = 1 
                GROUP BY rsvp_status";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['event_id' => $eventId]);
        
        $stats = ['PENDING' => 0, 'ACCEPTED' => 0, 'DECLINED' => 0, 'TOTAL' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $stats[$row['rsvp_status']] = (int)$row['count'];
            $stats['TOTAL'] += (int)$row['count'];
        }
        return $stats;
    }

    public function getGuestsList(int $eventId): array {
        $sql = "SELECT id, guest_email, rsvp_status, invited_at, responded_at 
                FROM event_guests 
                WHERE event_id = :event_id AND token_active = 1
                ORDER BY invited_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['event_id' => $eventId]);
        return $stmt->fetchAll();
    }

    public function getUserInvitationStats(string $email): array {
        $sql = "SELECT 
                    COUNT(eg.id) as total,
                    SUM(CASE WHEN eg.rsvp_status = 'ACCEPTED' THEN 1 ELSE 0 END) as accepted,
                    SUM(CASE WHEN eg.rsvp_status = 'PENDING' AND e.starts_at > NOW() THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN eg.rsvp_status = 'DECLINED' THEN 1 ELSE 0 END) as declined,
                    SUM(CASE WHEN e.starts_at <= NOW() THEN 1 ELSE 0 END) as past
                FROM event_guests eg
                JOIN events e ON eg.event_id = e.id
                WHERE eg.guest_email = :email AND eg.token_active = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $stats = $stmt->fetch();

        return [
            'total' => (int)($stats['total'] ?? 0),
            'accepted' => (int)($stats['accepted'] ?? 0),
            'pending' => (int)($stats['pending'] ?? 0),
            'declined' => (int)($stats['declined'] ?? 0),
            'past' => (int)($stats['past'] ?? 0)
        ];
    }

    public function isUserAcceptedGuest(int $eventId, int $userId): bool {
        $stmt = $this->db->prepare("SELECT id FROM event_guests WHERE event_id = :event_id AND registered_user_id = :user_id AND rsvp_status = 'ACCEPTED' AND token_active = 1 LIMIT 1");
        $stmt->execute(['event_id' => $eventId, 'user_id' => $userId]);
        return (bool)$stmt->fetch();
    }

    public function linkUserToGuests(string $email, int $userId): void {
        $stmt = $this->db->prepare("UPDATE event_guests SET registered_user_id = :user_id WHERE guest_email = :email AND registered_user_id IS NULL");
        $stmt->execute(['user_id' => $userId, 'email' => $email]);
    }
}