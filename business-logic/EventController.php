<?php
declare(strict_types=1);
class EventController {
    public function __construct(private PDO $db, private Event $event) {}
    public function createEvent(array $data): bool {
        return $this->event->saveEvent($this->validateData($data));
    }
    public function getEventDetails(int $id): array {
        return $this->event->findEvent($id) ?? throw new DomainException('Event not found.');
    }
    public function updateEvent(int $id,array $data): bool {
        $data=$this->validateData($data);
        $this->db->beginTransaction();
        try {
            $existing=$this->event->findEventForUpdate($id);
            if (!$existing || $existing['status']!=='Active') throw new DomainException('Event is not available for editing.');
            // Registration and update use the same event-row lock.
            $registered=(int)$existing['capacity']-(int)$existing['available_seats'];
            if ($data['capacity']<$registered) throw new DomainException('Capacity cannot be lower than the registered participant count.');
            $data['available_seats']=$data['capacity']-$registered;
            if (!$this->event->saveChanges($id,$data)) throw new RuntimeException('Update failed.');
            $this->db->commit(); return true;
        } catch (Throwable $e) { if($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
    public function cancelEvent(int $id): bool {
        $this->db->beginTransaction();
        try {
            $event=$this->event->findEventForUpdate($id);
            if (!$event || $event['status']!=='Active') throw new DomainException('Event not found or already canceled.');
            if (!$this->event->updateStatus($id,'Canceled')) throw new RuntimeException('Cancellation failed.');
            $this->db->commit(); return true;
        } catch(Throwable $e) { if($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
    public function getUpcomingEvents(): array { return $this->event->findUpcomingEvents(); }
    public function getAllEvents(): array { return $this->event->findAll(); }
    private function validateData(array $data): array {
        $title=trim((string)($data['title']??'')); $location=trim((string)($data['location']??''));
        $date=(string)($data['event_date']??''); $time=(string)($data['event_time']??'');
        $capacity=filter_var($data['capacity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]]);
        if ($title==='' || strlen($title)>150 || $location==='' || strlen($location)>255 || $capacity===false) throw new DomainException('Enter a valid title, location and positive capacity (up to 1,000,000).');
        $when=DateTimeImmutable::createFromFormat('!Y-m-d H:i',$date.' '.$time);
        if (!$when || $when->format('Y-m-d H:i')!==$date.' '.$time || $when <= new DateTimeImmutable()) throw new DomainException('Choose a valid future date and time.');
        return ['title'=>$title,'location'=>$location,'event_date'=>$date,'event_time'=>$time,'capacity'=>$capacity];
    }
}
