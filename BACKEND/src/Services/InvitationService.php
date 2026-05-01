<?php
namespace App\Services;

use App\Models\EventGuest;
use App\Models\RsvpStatus;
use App\Repositories\GuestRepository;
use App\Repositories\EventRepository;
use App\Repositories\UserRepository;
use App\Core\HttpException;
use Exception;

class InvitationService {
    private GuestRepository $guestRepository;
    private EventRepository $eventRepository;
    private UserRepository $userRepository;
    private EmailService $emailService;

    public function __construct() {
        $this->guestRepository = new GuestRepository();
        $this->eventRepository = new EventRepository();
        $this->userRepository = new UserRepository();
        $this->emailService = new EmailService();
    }

    public function inviteGuests(int $eventId, int $userId, string $userRole, ?array $emails): array {
        if (empty($emails)) {
            throw new HttpException("необходим массив email адресов", 400);
        }

        $event = $this->eventRepository->findById($eventId);
        if (!$event) {
            throw new HttpException("мероприятие не найдено", 404);
        }

        if ($event->creator_id !== $userId && $userRole !== 'ADMIN' && $userRole !== 'EDITOR') {
            throw new HttpException("вы не можете рассылать приглашения на чужое мероприятие", 403);
        }

        $sentCount = 0;
        foreach ($emails as $email) {
            $email = trim($email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $existingUser = $this->userRepository->findByEmail($email);

            $guest = new EventGuest();
            $guest->event_id = $eventId;
            $guest->guest_email = $email;
            $guest->registered_user_id = $existingUser ? $existingUser->id : null;
            $guest->guest_token = bin2hex(random_bytes(16));
            $guest->rsvp_status = RsvpStatus::PENDING;

            $this->guestRepository->create($guest);
            
            $this->emailService->sendInviteEmail($email, $event->title, $guest->guest_token);
            $sentCount++;
        }

        return ['invited_count' => $sentCount];
    }

    public function getEventByGuestToken(string $token): array {
        $guest = $this->guestRepository->findByToken($token);
        if (!$guest) {
            throw new HttpException("ссылка недействительна или просрочена", 404);
        }

        $event = $this->eventRepository->findById($guest->event_id);
        if (!$event) {
            throw new HttpException("мероприятие не найдено", 404);
        }

        if ($event->status->value === 'CANCELED') {
            throw new HttpException("это мероприятие было отменено", 403);
        }

        return [
            'event' => $event->toArray(),
            'guest' => $guest->toArray()
        ];
    }

    public function updateRsvp(string $token, ?string $status): void {
        if (empty($status)) {
            throw new HttpException("статус обязателен", 400);
        }

        $guest = $this->guestRepository->findByToken($token);
        if (!$guest) {
            throw new HttpException("ссылка недействительна", 404);
        }

        $event = $this->eventRepository->findById($guest->event_id);
        if (!$event) {
            throw new HttpException("мероприятие не найдено", 404);
        }

        if ($event->status->value === 'CANCELED') {
            throw new HttpException("это мероприятие было отменено", 403);
        }

        try {
            $validStatus = RsvpStatus::from($status);
        } catch (Exception $e) {
            throw new HttpException("неверный статус ответа", 400);
        }

        $this->guestRepository->updateRsvp($guest->id, $validStatus->value);
    }

    public function getCreatorGuestStats(int $eventId, int $userId, string $userRole): array {
        $event = $this->eventRepository->findById($eventId);
        if (!$event) {
            throw new HttpException("мероприятие не найдено", 404);
        }
        if ($event->creator_id !== $userId && $userRole !== 'ADMIN' && $userRole !== 'EDITOR') {
            throw new HttpException("доступ запрещен", 403);
        }

        return [
            'stats' => $this->guestRepository->getRsvpStats($eventId),
            'guests' => $this->guestRepository->getGuestsList($eventId)
        ];
    }

    public function getGuestRsvpStats(string $token): array {
        $guest = $this->guestRepository->findByToken($token);
        if (!$guest) {
            throw new HttpException("ссылка недействительна", 404);
        }
        return [
            'stats' => $this->guestRepository->getRsvpStats($guest->event_id)
        ];
    }

    public function getUserInvitationStats(string $email): array {
        return $this->guestRepository->getUserInvitationStats($email);
    }
}