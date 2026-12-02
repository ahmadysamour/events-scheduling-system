<?php
declare(strict_types=1);
class RegistrationController {
    public function __construct(private PDO $db, private Event $event, private Registration $registration) {}
    public function registerForEvent(int $id,array $data): bool {
        $name=trim((string)($data['participant_name']??'')); $email=strtolower(trim((string)($data['email']??'')));
        if ($name==='' || strlen($name)>150 || strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid name and email address.');
        // Lock the event before checking capacity and duplicate registrations.
        $this->db->beginTransaction();
        try {
            $event=$this->checkSeatAvailability($id);
            if ($this->registration->checkDuplicate($id,$email)) throw new DomainException('This email is already registered for the event.');
            if (!$this->registration->saveRegistration(['event_id'=>$id,'participant_name'=>$name,'email'=>$email])) throw new RuntimeException('Registration could not be saved.');
            $this->updateAvailableSeats($id,(int)$event['available_seats']);
            $this->db->commit(); return true;
        } catch(Throwable $e) { if($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
    private function checkSeatAvailability(int $id): array {
        $event=$this->event->findEventForUpdate($id);
        if (!$event || $event['status']!=='Active' || $event['event_date'].' '.$event['event_time'] <= date('Y-m-d H:i:s')) throw new DomainException('This event is not open for registration.');
        if ((int)$event['available_seats']<=0) throw new DomainException('This event is fully booked.');
        return $event;
    }
    private function updateAvailableSeats(int $id,int $current): void {
        $new=$current-1;
        if ($new<0 || !$this->event->saveAvailableSeats($id,$new)) throw new RuntimeException('Seat update failed.');
    }
    public function getParticipantList(int $id): array {
        $event=$this->event->findEvent($id)??throw new DomainException('Event not found.');
        $records=$this->registration->findByEvent($id);
        return ['event'=>$event,'records'=>$records,'total'=>count($records)];
    }
    public function getSeatAvailability(int $id): array {
        // A single event row is a consistent snapshot of capacity and remaining seats.
        $event=$this->event->findEvent($id)??throw new DomainException('Event not found.');
        if ($event['status']!=='Active') throw new DomainException('This event is canceled.');
        return ['event'=>$event,'capacity'=>(int)$event['capacity'],'registered'=>(int)$event['capacity']-(int)$event['available_seats'],'available'=>(int)$event['available_seats']];
    }
}
