<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\EventService;

class EventController {
    private EventService $eventService;

    public function __construct() {
        $this->eventService = new EventService();
    }

    public function create(Request $request): void {
        $data = $request->getJsonBody();
        
        // Достаем ID пользователя, который был извлечен из JWT-токена в Middleware
        $creatorId = $request->getAttribute('user_id'); 
        
        $event = $this->eventService->createEvent($creatorId, $data);
        
        Response::json([
            'message' => 'Мероприятие успешно создано',
            'data' => $event->toArray() 
        ], 201);
    }

    public function getOne(Request $request, string $id): void {
        $event = $this->eventService->getEventById((int)$id);
        
        Response::json([
            'data' => $event->toArray()
        ]);
    }

    public function update(Request $request, string $id): void {
        $data = $request->getJsonBody();
        $userId = $request->getAttribute('user_id');
        $userRole = $request->getAttribute('user_role');
        
        $event = $this->eventService->updateEvent((int)$id, $userId, $userRole, $data);
        
        Response::json([
            'message' => 'Мероприятие обновлено',
            'data' => $event->toArray()
        ]);
    }

    public function delete(Request $request, string $id): void {
        $userId = $request->getAttribute('user_id');
        $userRole = $request->getAttribute('user_role');
        
        $this->eventService->deleteEvent((int)$id, $userId, $userRole);
        
        Response::json([
            'message' => 'Мероприятие удалено'
        ]);
    }

    public function getStats(Request $request): void {
        $userId = $request->getAttribute('user_id');
        $userEmail = $request->getAttribute('user_email');
        
        $stats = $this->eventService->getDashboardStats($userId, $userEmail);

        Response::json([
            'data' => $stats
        ]);
    }

    public function getMyEvents(Request $request): void {
        $userId = $request->getAttribute('user_id');
        
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 10;

        $result = $this->eventService->getUserEvents($userId, $page, $limit);
        
        Response::json([
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'count' => count($result['items']),
                'total' => $result['total']
            ],
            'data' => $result['items']
        ]);
    }
}