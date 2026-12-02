<?php
declare(strict_types=1);
// Unit tests use in-memory doubles. No live MySQL connection is required.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/../data/Event.php';require __DIR__.'/../data/Registration.php';require __DIR__.'/../business-logic/EventController.php';require __DIR__.'/../business-logic/RegistrationController.php';
class MemoryPDO extends PDO {
    public array $events=[],$records=[];private ?array $snapshot=null;
    public function __construct(){}
    public function beginTransaction():bool{$this->snapshot=[$this->events,$this->records];return true;}
    public function inTransaction():bool{return $this->snapshot!==null;}
    public function commit():bool{$this->snapshot=null;return true;}
    public function rollBack():bool{[$this->events,$this->records]=$this->snapshot;$this->snapshot=null;return true;}
}
class MemoryEvent extends Event {
    public bool $failUpdate=false;
    public function __construct(private MemoryPDO $memory){}
    public function saveEvent(array $data):bool{$id=count($this->memory->events)+1;$this->memory->events[$id]=$data+['id'=>$id,'status'=>'Active','available_seats'=>$data['capacity']];return true;}
    public function findEvent(int $id):?array{return $this->memory->events[$id]??null;}
    public function findEventForUpdate(int $id):?array{if(!$this->memory->inTransaction())throw new LogicException('Expected a transaction');return $this->findEvent($id);}
    public function saveChanges(int $id,array $data):bool{$this->memory->events[$id]=array_replace($this->memory->events[$id],$data);return true;}
    public function updateStatus(int $id,string $status):bool{$this->memory->events[$id]['status']=$status;return true;}
    public function findUpcomingEvents():array{return array_values(array_filter($this->memory->events,fn($e)=>$e['status']==='Active'&&$e['event_date'].' '.$e['event_time']>date('Y-m-d H:i:s')));}
    public function saveAvailableSeats(int $id,int $seats):bool{if($this->failUpdate)return false;$this->memory->events[$id]['available_seats']=$seats;return true;}
}
class MemoryRegistration extends Registration {
    public function __construct(private MemoryPDO $memory){}
    public function saveRegistration(array $data):bool{$this->memory->records[]=$data;return true;}
    public function findByEvent(int $id):array{return array_values(array_filter($this->memory->records,fn($r)=>$r['event_id']===$id));}
    public function countByEvent(int $id):int{return count($this->findByEvent($id));}
    public function checkDuplicate(int $id,string $email):bool{foreach($this->findByEvent($id) as $row)if($row['email']===$email)return true;return false;}
}
function verify(bool $value):void{if(!$value)throw new RuntimeException('Assertion failed');}
function rejected(callable $fn,string $type=DomainException::class):void{try{$fn();}catch(Throwable $e){if($e instanceof $type)return;throw $e;}throw new LogicException('Expected rejection');}
$db=new MemoryPDO();$e=new MemoryEvent($db);$r=new MemoryRegistration($db);$ec=new EventController($db,$e);$rc=new RegistrationController($db,$e,$r);
$data=['title'=>'Workshop','event_date'=>date('Y-m-d',strtotime('+7 days')),'event_time'=>'10:00','location'=>'Lab','capacity'=>2];$person=['participant_name'=>'Example Person','email'=>'person@example.com'];
$tests=[
'UC-01 create initializes capacity'=>function()use($ec,$e,$data){verify($ec->createEvent($data));verify($e->findEvent(1)['available_seats']===2);},
'UC-01 rejects zero capacity'=>fn()=>rejected(fn()=>$ec->createEvent(array_replace($data,['capacity'=>0]))),
'UC-06 upcoming event appears'=>fn()=>verify(count($ec->getUpcomingEvents())===1),
'UC-07/08/09 successful registration consumes one seat'=>function()use($rc,$e,$r,$person){verify($rc->registerForEvent(1,$person));verify($e->findEvent(1)['available_seats']===1);verify($r->countByEvent(1)===1);},
'UC-07 duplicate email rejected'=>fn()=>rejected(fn()=>$rc->registerForEvent(1,$person)),
'UC-07 invalid email rejected'=>fn()=>rejected(fn()=>$rc->registerForEvent(1,['participant_name'=>'X','email'=>'bad'])),
'UC-09 failure rolls back registration and seat count'=>function()use($rc,$e,$r){$e->failUpdate=true;rejected(fn()=>$rc->registerForEvent(1,['participant_name'=>'Other','email'=>'other@example.com']),RuntimeException::class);$e->failUpdate=false;verify($r->countByEvent(1)===1&&$e->findEvent(1)['available_seats']===1);},
'UC-04 participant list returns correct total'=>fn()=>verify($rc->getParticipantList(1)['total']===1),
'UC-05 seat statistics consistent'=>fn()=>verify($rc->getSeatAvailability(1)['registered']===1&&$rc->getSeatAvailability(1)['available']===1),
'UC-02 capacity change preserves registrations'=>function()use($ec,$e,$data){verify($ec->updateEvent(1,array_replace($data,['capacity'=>1])));verify($e->findEvent(1)['available_seats']===0);},
'UC-08 fully booked event rejects registration'=>fn()=>rejected(fn()=>$rc->registerForEvent(1,['participant_name'=>'Other','email'=>'other@example.com'])),
'UC-02 cannot lower capacity below registrations'=>function()use($ec,$rc,$data){$ec->updateEvent(1,array_replace($data,['capacity'=>3]));$rc->registerForEvent(1,['participant_name'=>'Other','email'=>'other@example.com']);rejected(fn()=>$ec->updateEvent(1,array_replace($data,['capacity'=>1])));},
'UC-03 cancel retains registration records'=>function()use($ec,$e,$r){verify($ec->cancelEvent(1));verify($e->findEvent(1)['status']==='Canceled'&&$r->countByEvent(1)===2);},
'UC-06 canceled event excluded'=>fn()=>verify(count($ec->getUpcomingEvents())===0),
'UC-08 canceled event rejects registration'=>fn()=>rejected(fn()=>$rc->registerForEvent(1,['participant_name'=>'Third','email'=>'third@example.com'])),
];
$pass=0;foreach($tests as $name=>$test){try{$test();echo "PASS $name\n";$pass++;}catch(Throwable $ex){echo "FAIL $name: {$ex->getMessage()}\n";}}
echo "$pass/".count($tests)." unit tests passed (in-memory doubles; not MySQL integration tests).\n";exit($pass===count($tests)?0:1);
