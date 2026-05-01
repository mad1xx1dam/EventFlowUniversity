<?php
namespace App\Models;

use DateTimeImmutable;

class EventGuest {
    public ?int $id = null;
    public int $event_id;
    public ?int $registered_user_id = null;
    public string $guest_email;
    public string $guest_token;
    public RsvpStatus $rsvp_status;
    public bool $token_active;
    public DateTimeImmutable $invited_at;
    public ?DateTimeImmutable $responded_at = null;

    public static function fromArray(array $data): self {
        $guest = new self();
        $guest->id = (int)$data['id'];
        $guest->event_id = (int)$data['event_id'];
        $guest->registered_user_id = isset($data['registered_user_id']) ? (int)$data['registered_user_id'] : null;
        $guest->guest_email = $data['guest_email'];
        $guest->guest_token = $data['guest_token'];
        $guest->rsvp_status = RsvpStatus::from($data['rsvp_status']);
        $guest->token_active = (bool)$data['token_active'];
        
        $guest->invited_at = new DateTimeImmutable($data['invited_at']);
        if (!empty($data['responded_at'])) {
            $guest->responded_at = new DateTimeImmutable($data['responded_at']);
        }
        
        return $guest;
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'guest_email' => $this->guest_email,
            'rsvp_status' => $this->rsvp_status->value,
            'invited_at' => $this->invited_at->format('c'),
            'responded_at' => $this->responded_at ? $this->responded_at->format('c') : null
        ];
    }
}