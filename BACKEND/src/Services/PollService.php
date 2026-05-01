<?php
namespace App\Services;

use App\Models\Poll;
use App\Models\PollOption;
use App\Repositories\PollRepository;
use App\Repositories\EventRepository;
use App\Repositories\GuestRepository;
use App\Core\HttpException;
use Exception;

class PollService {
    private PollRepository $pollRepository;
    private EventRepository $eventRepository;
    private GuestRepository $guestRepository;

    public function __construct() {
        $this->pollRepository = new PollRepository();
        $this->eventRepository = new EventRepository();
        $this->guestRepository = new GuestRepository();
    }

    public function createPoll(int $eventId, int $userId, string $userRole, string $question, ?array $optionsTexts): Poll {
        if (empty($question) || empty($optionsTexts) || count($optionsTexts) < 2) {
            throw new HttpException("вопрос и минимум два варианта ответа обязательны", 400);
        }

        $event = $this->eventRepository->findById($eventId);
        if (!$event) {
            throw new HttpException("мероприятие не найдено", 404);
        }

        if ($event->creator_id !== $userId && $userRole !== 'ADMIN' && $userRole !== 'EDITOR') {
            throw new HttpException("только создатель может добавлять опросы", 403);
        }

        $poll = new Poll();
        $poll->event_id = $eventId;
        $poll->question = $question;

        foreach ($optionsTexts as $text) {
            if (empty(trim($text))) continue;
            
            $option = new PollOption();
            $option->text = trim($text);
            $poll->options[] = $option;
        }

        if (count($poll->options) < 2) {
            throw new HttpException("необходимо минимум два заполненных варианта", 400);
        }

        try {
            return $this->pollRepository->createPoll($poll);
        } catch (Exception $e) {
            throw new HttpException($e->getMessage(), 500);
        }
    }

    public function getEventPolls(int $eventId): array {
        return $this->pollRepository->getPollsByEventId($eventId);
    }

    public function vote(int $pollId, int $optionId, int $userId, string $userRole): void {
        if ($optionId <= 0) {
            throw new HttpException("не выбран вариант ответа", 400);
        }

        $poll = $this->pollRepository->findById($pollId);
        if (!$poll) {
            throw new HttpException("опрос не найден", 404);
        }

        $event = $this->eventRepository->findById($poll->event_id);
        
        if ($event->status->value === 'CANCELED') {
            throw new HttpException("голосование закрыто: мероприятие отменено", 403);
        }

        $canManage = $userRole === 'ADMIN' || $event->creator_id === $userId;
        $canVote = $canManage || $this->guestRepository->isUserAcceptedGuest($event->id, $userId);

        if (!$canVote) {
            throw new HttpException("у вас нет доступа к этому опросу", 403);
        }

        try {
            $this->pollRepository->vote($pollId, $optionId, $userId);
        } catch (Exception $e) {
            throw new HttpException($e->getMessage(), 400);
        }
    }

    public function getPollStats(int $pollId): array {
        return $this->pollRepository->getPollStatsOnly($pollId);
    }
}