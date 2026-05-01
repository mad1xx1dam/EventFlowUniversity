<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\Event;
use PDO;
use Exception;

class EventRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function create(Event $event): Event {
        $sql = "INSERT INTO events (creator_id, title, description, starts_at, address, lat, lon, status, created_at, updated_at) 
                VALUES (:creator_id, :title, :description, :starts_at, :address, :lat, :lon, :status, NOW(), NOW())";
        
        $stmt = $this->db->prepare($sql);
        
        $success = $stmt->execute([
            'creator_id' => $event->creator_id,
            'title' => $event->title,
            'description' => $event->description,
            'starts_at' => $event->starts_at->format('Y-m-d H:i:s'), 
            'address' => $event->address,
            'lat' => $event->lat,
            'lon' => $event->lon,
            'status' => $event->status->value
        ]);

        if (!$success) {
            throw new Exception("Ошибка при сохранении мероприятия в базу");
        }

        $event->id = (int)$this->db->lastInsertId();
        return $event;
    }

    public function findById(int $id): ?Event {
        // Делаем JOIN, чтобы достать имя и почту создателя
        $sql = "SELECT e.*, 
                       u.name AS creator_name, 
                       u.email AS creator_email 
                FROM events e
                JOIN users u ON e.creator_id = u.id
                WHERE e.id = :id LIMIT 1";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        
        return $data ? Event::fromArray($data) : null;
    }

    public function update(Event $event): void {
        $sql = "UPDATE events 
                SET title = :title, 
                    description = :description, 
                    starts_at = :starts_at, 
                    address = :address, 
                    lat = :lat, 
                    lon = :lon, 
                    status = :status,
                    updated_at = NOW() 
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'starts_at' => $event->starts_at->format('Y-m-d H:i:s'),
            'address' => $event->address,
            'lat' => $event->lat,
            'lon' => $event->lon,
            'status' => $event->status->value
        ]);
    }

    public function delete(int $id): void {
        $stmt = $this->db->prepare("UPDATE events SET status = 'CANCELED' WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    public function getCreatedEventsStats(int $userId): array {
        $sql = "SELECT
                    COUNT(id) as total,
                    SUM(CASE WHEN starts_at > NOW() AND status = 'ACTIVE' THEN 1 ELSE 0 END) as future_active,
                    SUM(CASE WHEN starts_at <= NOW() AND status = 'ACTIVE' THEN 1 ELSE 0 END) as past_active,
                    SUM(CASE WHEN status = 'CANCELED' THEN 1 ELSE 0 END) as canceled
                FROM events 
                WHERE creator_id = :user_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $stats = $stmt->fetch();

        return [
            'total' => (int)($stats['total'] ?? 0),
            'future_active' => (int)($stats['future_active'] ?? 0),
            'past_active' => (int)($stats['past_active'] ?? 0),
            'canceled' => (int)($stats['canceled'] ?? 0)
        ];
    }

    public function getUserEvents(int $userId, int $page = 1, int $limit = 10): array {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT * FROM events 
                WHERE creator_id = :user_id 
                ORDER BY starts_at DESC 
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        // Для LIMIT и OFFSET в PDO часто нужно явно указывать тип INT
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetchAll();
        
        // Превращаем массив строк из БД в массив красивых массивов для JSON
        return array_map(function($row) {
            return Event::fromArray($row)->toArray();
        }, $data);
    }

    public function getUserEventsCount(int $userId): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM events WHERE creator_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        return (int)$stmt->fetchColumn();
    }
}