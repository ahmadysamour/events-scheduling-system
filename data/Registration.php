<?php
declare(strict_types=1);
class Registration {
    public function __construct(protected PDO $db) {}
    public function saveRegistration(array $data): bool {
        return $this->db->prepare('INSERT INTO registrations (event_id,participant_name,email) VALUES (?,?,?)')->execute([$data['event_id'],$data['participant_name'],$data['email']]);
    }
    public function findByEvent(int $id): array {
        $stmt=$this->db->prepare('SELECT * FROM registrations WHERE event_id=? ORDER BY registered_at,id');
        $stmt->execute([$id]); return $stmt->fetchAll();
    }
    public function countByEvent(int $id): int {
        $stmt=$this->db->prepare('SELECT COUNT(*) FROM registrations WHERE event_id=?');
        $stmt->execute([$id]); return (int)$stmt->fetchColumn();
    }
    public function checkDuplicate(int $id,string $email): bool {
        $stmt=$this->db->prepare('SELECT 1 FROM registrations WHERE event_id=? AND email=?');
        $stmt->execute([$id,$email]); return (bool)$stmt->fetchColumn();
    }
}
