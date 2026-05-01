<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\InvitationService;

class GuestController {
    private InvitationService $invitationService;

    public function __construct() {
        $this->invitationService = new InvitationService();
    }

    public function invite(Request $request, string $eventId): void {
        $data = $request->getJsonBody();
        $userId = $request->getAttribute('user_id');
        $userRole = $request->getAttribute('user_role');

        $emails = $data['emails'] ?? null;

        $result = $this->invitationService->inviteGuests((int)$eventId, $userId, $userRole, $emails);

        Response::json([
            'message' => 'Приглашения успешно отправлены',
            'data' => $result
        ]);
    }

    public function getGuestInfo(Request $request, string $guestToken): void {
        $data = $this->invitationService->getEventByGuestToken($guestToken);
        Response::json(['data' => $data]);
    }

    public function respondRsvp(Request $request, string $guestToken): void {
        $data = $request->getJsonBody();
        $status = $data['status'] ?? null;

        $this->invitationService->updateRsvp($guestToken, $status);

        Response::json(['message' => 'Ваш ответ сохранен']);
    }

    public function getCreatorStats(Request $request, string $eventId): void {
        $userId = $request->getAttribute('user_id');
        $userRole = $request->getAttribute('user_role');
        $data = $this->invitationService->getCreatorGuestStats((int)$eventId, $userId, $userRole);
        Response::json(['data' => $data]);
    }

    public function getPublicStats(Request $request, string $guestToken): void {
        $data = $this->invitationService->getGuestRsvpStats($guestToken);
        Response::json(['data' => $data]);
    }
}