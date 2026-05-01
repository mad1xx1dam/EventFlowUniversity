<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\Poll;
use PDO;
use Exception;

class PollRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function createPoll(Poll $poll): Poll {
        $this->db->beginTransaction();
        
        try {
            $stmt = $this->db->prepare("INSERT INTO polls (event_id, question, created_at) VALUES (:event_id, :question, NOW())");
            $stmt->execute([
                'event_id' => $poll->event_id,
                'question' => $poll->question
            ]);
            
            $poll->id = (int)$this->db->lastInsertId();

            $stmtOpt = $this->db->prepare("INSERT INTO poll_options (poll_id, option_text) VALUES (:poll_id, :text)");
            
            foreach ($poll->options as $option) {
                $stmtOpt->execute([
                    'poll_id' => $poll->id,
                    'text' => $option->text
                ]);
                $option->id = (int)$this->db->lastInsertId();
                $option->poll_id = $poll->id;
            }

            $this->db->commit();
            return $poll;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new Exception("ошибка при создании опроса");
        }
    }

    public function getPollsByEventId(int $eventId): array {
        $stmt = $this->db->prepare("SELECT * FROM polls WHERE event_id = :event_id ORDER BY created_at DESC");
        $stmt->execute(['event_id' => $eventId]);
        $pollsData = $stmt->fetchAll();

        $polls = [];
        foreach ($pollsData as $row) {
            $poll = Poll::fromArray($row);
            
            // достаем варианты ответов и сразу считаем количество голосов для каждого
            $optStmt = $this->db->prepare("
                SELECT po.*, COUNT(pv.id) as votes_count 
                FROM poll_options po 
                LEFT JOIN poll_votes pv ON po.id = pv.option_id 
                WHERE po.poll_id = :poll_id 
                GROUP BY po.id
            ");
            $optStmt->execute(['poll_id' => $poll->id]);
            $optionsData = $optStmt->fetchAll();
            
            foreach ($optionsData as $optRow) {
                $poll->options[] = PollOption::fromArray($optRow);
            }
            $polls[] = $poll;
        }
        
        return $polls;
    }

    public function vote(int $pollId, int $optionId, int $userId): void {
        // проверяем, не голосовал ли уже этот пользователь в этом опросе
        $check = $this->db->prepare("SELECT id FROM poll_votes WHERE poll_id = :poll_id AND user_id = :user_id");
        $check->execute(['poll_id' => $pollId, 'user_id' => $userId]);
        
        if ($check->fetch()) {
            throw new Exception("вы уже проголосовали в этом опросе");
        }

        $stmt = $this->db->prepare("INSERT INTO poll_votes (poll_id, option_id, user_id, created_at) VALUES (:poll_id, :option_id, :user_id, NOW())");
        $stmt->execute([
            'poll_id' => $pollId,
            'option_id' => $optionId,
            'user_id' => $userId
        ]);
    }

    public function getPollStatsOnly(int $pollId): array {
        $stmt = $this->db->prepare("
            SELECT po.id as option_id, COUNT(pv.id) as votes_count 
            FROM poll_options po 
            LEFT JOIN poll_votes pv ON po.id = pv.option_id 
            WHERE po.poll_id = :poll_id 
            GROUP BY po.id
        ");
        $stmt->execute(['poll_id' => $pollId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?Poll {
        $stmt = $this->db->prepare("SELECT * FROM polls WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        return $data ? Poll::fromArray($data) : null;
    }
}