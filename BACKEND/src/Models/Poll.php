<?php
namespace App\Models;

class Poll {
    public ?int $id = null;
    public int $event_id;
    public string $question;
    public array $options = [];

    public static function fromArray(array $data): self {
        $poll = new self();
        $poll->id = (int)$data['id'];
        $poll->event_id = (int)$data['event_id'];
        $poll->question = $data['question'];
        return $poll;
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'options' => array_map(fn($opt) => $opt->toArray(), $this->options)
        ];
    }
}