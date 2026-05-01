<?php
namespace App\Services;

use App\Models\Event;
use App\Models\EventStatus;
use App\Repositories\EventRepository;
use App\Core\HttpException;
use DateTimeImmutable;
use Exception;
use App\Services\InvitationService;

class EventService {
    private EventRepository $eventRepository;
    private InvitationService $invitationService;

    public function __construct() {
        $this->eventRepository = new EventRepository();
        $this->invitationService = new InvitationService();
    }

    public function createEvent(int $creatorId, array $data): Event {
        if (empty($data['title']) || empty($data['starts_at']) || empty($data['address'])) {
            throw new HttpException("Название, дата начала и адрес обязательны", 400);
        }

        try {
            $startsAt = new DateTimeImmutable($data['starts_at']);
        } catch (Exception $e) {
            throw new HttpException("Неверный формат даты", 400);
        }

        if ($startsAt < new DateTimeImmutable()) {
            throw new HttpException("Мероприятие не может быть создано в прошлом", 400);
        }

        $event = new Event();
        $event->creator_id = $creatorId;
        $event->title = $data['title'];
        $event->description = $data['description'] ?? null;
        $event->starts_at = $startsAt;
        $event->address = $data['address'];
        $event->lat = isset($data['lat']) ? (float)$data['lat'] : null;
        $event->lon = isset($data['lon']) ? (float)$data['lon'] : null;
        $event->status = EventStatus::ACTIVE;

        return $this->eventRepository->create($event);
    }

    public function getEventById(int $id): Event {
        $event = $this->eventRepository->findById($id);
        if (!$event) {
            throw new HttpException("Мероприятие не найдено", 404);
        }
        return $event;
    }

    public function updateEvent(int $id, int $userId, string $userRole, array $data): Event {
        $event = $this->getEventById($id);

        if ($event->creator_id !== $userId && $userRole !== 'ADMIN' && $userRole !== 'EDITOR') {
            throw new HttpException("Вы не можете редактировать чужое мероприятие", 403);
        }

        // запрет на редактирование мероприятий, которые уже начались или прошли
        if ($event->starts_at < new DateTimeImmutable()) {
            throw new HttpException("Нельзя редактировать прошедшее мероприятие", 403);
        }

        if (!empty($data['title'])) $event->title = $data['title'];
        if (isset($data['description'])) $event->description = $data['description'];
        if (!empty($data['address'])) $event->address = $data['address'];
        
        if (!empty($data['starts_at'])) {
            try {
                $newDate = new DateTimeImmutable($data['starts_at']);
                // дополнительно запрещаем переносить дату в прошлое
                if ($newDate < new DateTimeImmutable()) {
                    throw new HttpException("Нельзя перенести мероприятие на прошедшую дату", 400);
                }
                $event->starts_at = $newDate;
            } catch (Exception $e) {
                throw new HttpException("Неверный формат даты", 400);
            }
        }

        if (isset($data['status'])) {
            $event->status = \App\Models\EventStatus::from($data['status']);
        }

        $this->eventRepository->update($event);
        return $event;
    }

    public function deleteEvent(int $id, int $userId, string $userRole): void {
        $event = $this->getEventById($id);

        if ($event->creator_id !== $userId && $userRole !== 'ADMIN') {
            throw new HttpException("Вы не можете удалить чужое мероприятие", 403);
        }

        $this->eventRepository->delete($id);
    }

    public function getDashboardStats(int $userId, string $userEmail): array {
        $createdStats = $this->eventRepository->getCreatedEventsStats($userId);
        $invitationStats = $this->invitationService->getUserInvitationStats($userEmail);

        return [
            'created_events' => $createdStats,
            'invitations' => $invitationStats
        ];
    }

    public function getUserEvents(int $userId, int $page, int $limit): array {
        $items = $this->eventRepository->getUserEvents($userId, $page, $limit);
        $total = $this->eventRepository->getUserEventsCount($userId);
        
        return [
            'items' => $items,
            'total' => $total
        ];
    }
}