<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\PollService;

class PollController {
    private PollService $pollService;

    public function __construct() {
        $this->pollService = new PollService();
    }

    public function create(Request $request, string $eventId): void {
        $data = $request->getJsonBody();
        $userId = $request->getAttribute('user_id');
        $userRole = $request->getAttribute('user_role');

        $question = $data['question'] ?? '';
        $options = $data['options'] ?? null;

        $poll = $this->pollService->createPoll((int)$eventId, $userId, $userRole, $question, $options);

        Response::json([
            'message' => 'опрос успешно создан',
            'data' => $poll->toArray()
        ], 201);
    }

    public function getPolls(Request $request, string $eventId): void {
        $polls = $this->pollService->getEventPolls((int)$eventId);
        
        Response::json([
            'data' => array_map(fn($p) => $p->toArray(), $polls)
        ]);
    }

    public function vote(Request $request, string $pollId): void {
        $data = $request->getJsonBody();
        $userId = $request->getAttribute('user_id');
        $userRole = $request->getAttribute('user_role');
        $optionId = $data['option_id'] ?? 0;

        $this->pollService->vote((int)$pollId, (int)$optionId, $userId, $userRole);

        Response::json(['message' => 'голос учтен']);
    }

    public function getStats(Request $request, string $pollId): void {
        $stats = $this->pollService->getPollStats((int)$pollId);
        Response::json(['data' => $stats]);
    }
}