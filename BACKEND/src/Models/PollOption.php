<?php
namespace App\Models;

class PollOption {
    public ?int $id = null;
    public int $poll_id;
    public string $text;
    public int $votes_count = 0;

    public static function fromArray(array $data): self {
        $option = new self();
        $option->id = (int)$data['id'];
        $option->poll_id = (int)$data['poll_id'];
        $option->text = $data['option_text'];
        $option->votes_count = (int)($data['votes_count'] ?? 0);
        return $option;
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'text' => $this->text,
            'votes_count' => $this->votes_count
        ];
    }
}