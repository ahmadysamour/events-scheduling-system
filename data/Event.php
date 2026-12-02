<?php
declare(strict_types=1);
class Event {
    public function __construct(protected PDO $db) {}
    public function saveEvent(array $data): bool {
        $sql = 'INSERT INTO events (title,event_date,event_time,location,capacity,available_seats) VALUES (?,?,?,?,?,?)';
        return $this->db->prepare($sql)->execute([$data['title'],$data['event_date'],$data['event_time'],$data['location'],$data['capacity'],$data['capacity']]);
    }
    public function findEvent(int $id): ?array { return $this->find($id, false); }
    public function findEventForUpdate(int $id): ?array { return $this->find($id, true); }
    private function find(int $id, bool $lock): ?array {
        $stmt = $this->db->prepare('SELECT * FROM events WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''));
        $stmt->execute([$id]); return $stmt->fetch() ?: null;
    }
    public function saveChanges(int $id, array $data): bool {
        return $this->db->prepare('UPDATE events SET title=?,event_date=?,event_time=?,location=?,capacity=?,available_seats=? WHERE id=?')->execute([$data['title'],$data['event_date'],$data['event_time'],$data['location'],$data['capacity'],$data['available_seats'],$id]);
    }
    public function updateStatus(int $id, string $status): bool {
        return $this->db->prepare('UPDATE events SET status=? WHERE id=?')->execute([$status,$id]);
    }
    public function findUpcomingEvents(): array {
        $stmt = $this->db->prepare("SELECT * FROM events WHERE status='Active' AND TIMESTAMP(event_date,event_time)>? ORDER BY event_date,event_time,id");
        $stmt->execute([date('Y-m-d H:i:s')]); return $stmt->fetchAll();
    }
    public function findAll(): array { return $this->db->query('SELECT * FROM events ORDER BY event_date,event_time,id')->fetchAll(); }
    public function saveAvailableSeats(int $id, int $seats): bool {
        $stmt=$this->db->prepare('UPDATE events SET available_seats=? WHERE id=? AND available_seats>0');
        $stmt->execute([$seats,$id]); return $stmt->rowCount()===1;
    }
}
