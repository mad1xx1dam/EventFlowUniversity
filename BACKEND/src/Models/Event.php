<?php
namespace App\Models;

use DateTimeImmutable;
use Exception;

class Event {
    public ?int $id = null;
    public int $creator_id;
    public ?User $creator = null; // Опциональный объект создателя
    public string $title;
    public ?string $description;
    public DateTimeImmutable $starts_at; 
    public string $address;
    public ?float $lat;
    public ?float $lon;
    public ?string $poster_path;
    public EventStatus $status;
    public DateTimeImmutable $created_at;
    public DateTimeImmutable $updated_at;

    public static function fromArray(array $data): self {
        $event = new self();
        $event->id = (int)($data['id'] ?? 0) ?: null;
        $event->creator_id = (int)$data['creator_id'];
        $event->title = $data['title'];
        $event->description = $data['description'] ?? null;
        
        try {
            $event->starts_at = new DateTimeImmutable($data['starts_at']);
            $event->created_at = new DateTimeImmutable($data['created_at']);
            $event->updated_at = new DateTimeImmutable($data['updated_at']);
        } catch (Exception $e) {
            $event->starts_at = new DateTimeImmutable(); 
            $event->created_at = new DateTimeImmutable();
            $event->updated_at = new DateTimeImmutable();
        }

        $event->address = $data['address'];
        $event->lat = isset($data['lat']) ? (float)$data['lat'] : null;
        $event->lon = isset($data['lon']) ? (float)$data['lon'] : null;
        $event->poster_path = $data['poster_path'] ?? null;
        $event->status = EventStatus::from($data['status'] ?? 'ACTIVE');
        
        // Если запрос в БД сделал JOIN и принес данные пользователя
        if (isset($data['creator_name'], $data['creator_email'])) {
            $user = new User();
            $user->id = $event->creator_id;
            $user->name = $data['creator_name'];
            $user->email = $data['creator_email'];
            $event->creator = $user;
        }
        
        return $event;
    }

    public function toArray(): array {
        $result = [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'starts_at' => $this->starts_at->format('c'), 
            'address' => $this->address,
            'lat' => $this->lat,
            'lon' => $this->lon,
            'poster_path' => $this->poster_path,
            'status' => $this->status->value
        ];

        // Если создатель загружен, вкладываем его в JSON
        if ($this->creator) {
            $result['creator'] = [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'email' => $this->creator->email
            ];
        } else {
            // Если нет, отдаем просто ID (на всякий случай)
            $result['creator_id'] = $this->creator_id;
        }

        return $result;
    }
}