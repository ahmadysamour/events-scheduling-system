<?php
declare(strict_types=1);
// All web requests pass through this entry point. No framework is used.
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: same-origin'); header('Cache-Control: no-store');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
session_start(); $_SESSION['csrf']??=bin2hex(random_bytes(32));
$root=dirname(__DIR__);
foreach(['presentation/layout','presentation/EventForm','presentation/EventListView','presentation/ParticipantListView','presentation/SeatAvailabilityView','presentation/RegistrationForm','data/Database','data/Event','data/Registration','business-logic/EventController','business-logic/RegistrationController'] as $file) require $root.'/'.$file.'.php';
function redirectTo(string $page,array $params=[]): never { header('Location: '.url($page,$params),true,303); exit; }
function flash(string $message): void { $_SESSION['flash']=$message; }
function renderManage(array $events,bool $dashboard): void {
    pageHeading('ORGANIZER / WORKSPACE',$dashboard?'Dashboard':'Manage events',$dashboard?'A clear overview of your events and registrations.':'Create, update, cancel and monitor your events.');
    if($dashboard){$up=array_filter($events,fn($e)=>$e['status']==='Active'&&$e['event_date'].' '.$e['event_time']>date('Y-m-d H:i:s')); $registered=array_sum(array_map(fn($e)=>(int)$e['capacity']-(int)$e['available_seats'],$events)); ?><div class="metrics"><?php foreach(['Total events'=>count($events),'Upcoming events'=>count($up),'Registrations'=>$registered,'Upcoming seats'=>array_sum(array_column($up,'available_seats'))] as $label=>$value): ?><div class="metric"><small><?=h($label)?></small><strong><?=h($value)?></strong></div><?php endforeach; ?></div><?php }
    ?><section class="panel"><div class="section-heading"><h2>Events</h2><?=linkTo('create','+ Create event',[],'btn primary')?></div><div class="table-scroll"><table><thead><tr><th>Event</th><th>Date &amp; time</th><th>Registered</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($events as $event): $s=status($event); ?><tr><td><strong><?=h($event['title'])?></strong><small class="muted block"><?=h($event['location'])?></small></td><td><?=h(formatDate($event))?></td><td><?=h((int)$event['capacity']-(int)$event['available_seats'])?> / <?=h($event['capacity'])?></td><td><span class="status <?=h(strtolower($s))?>"><?=h($s)?></span></td><td><div class="table-actions"><?=linkTo('participants','Participants',['id'=>$event['id']],'btn secondary small')?><?php if($event['status']==='Active'): ?><?=linkTo('seats','Seats',['id'=>$event['id']],'btn secondary small')?><?=linkTo('edit','Edit',['id'=>$event['id']],'btn secondary small')?><?php (new EventForm())->requestConfirmation((int)$event['id']); endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div><?php if(!$events): ?><p class="empty">No events yet. Create your first event.</p><?php endif; ?></section><?php
}
$config=is_file($root.'/config/config.local.php')?require $root.'/config/config.local.php':require $root.'/config/config.example.php';
date_default_timezone_set($config['timezone']);
$page=is_string($_GET['page']??null)?$_GET['page']:'events';
$admin=in_array($page,['dashboard','manage','create','edit','cancel','participants','seats','logout'],true);
$post=$_SERVER['REQUEST_METHOD']==='POST';
$message=$_SESSION['flash']??null; unset($_SESSION['flash']); $error=null;
if($post && (!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))) { http_response_code(403); layout('Request rejected',false,fn()=>pageHeading('SECURITY','Request rejected','Refresh the page and try again.')); exit; }
if($admin && empty($_SESSION['organizer'])) redirectTo('login');
if($page==='logout'){if(!$post){http_response_code(405);exit;} $_SESSION=[]; session_destroy();redirectTo('events');}
if($page==='login'){
    if($post){$attempts=$_SESSION['login_attempts']??0; $until=$_SESSION['login_until']??0;
        if($until>time()) $error='Too many attempts. Try again in a minute.';
        elseif(!$config['organizer_password_hash']) $error='Organizer password not configured. Run setup.php from the command line.';
        elseif(is_string($_POST['password']??null)&&password_verify($_POST['password'],$config['organizer_password_hash'])){session_regenerate_id(true);$_SESSION['organizer']=true;$_SESSION['csrf']=bin2hex(random_bytes(32));unset($_SESSION['login_attempts'],$_SESSION['login_until']);redirectTo('dashboard');}
        else{$_SESSION['login_attempts']=$attempts+1;if($_SESSION['login_attempts']>=5){$_SESSION['login_until']=time()+60;$_SESSION['login_attempts']=0;}$error='Incorrect organizer password.';}
    }
    layout('Organizer sign in',false,function(){pageHeading('ORGANIZER PORTAL','Welcome back','Sign in to manage your events.');?><section class="panel form-panel"><form method="post" action="<?=h(url('login'))?>"><?=csrfField()?><label for="password">Organizer password</label><input id="password" name="password" type="password" autocomplete="current-password" required><div class="actions"><button class="btn primary">Sign in</button></div></form></section><?php },null,$error);exit;
}
try { $db=Database::connect($config); } catch(Throwable $e){error_log($e->getMessage());http_response_code(503);layout('Setup required',false,function(){pageHeading('LOCAL SETUP','Database connection unavailable','Start MySQL in XAMPP, import database/schema.sql and verify config/config.local.php.');});exit;}
$event=new Event($db);$reg=new Registration($db);$ec=new EventController($db,$event);$rc=new RegistrationController($db,$event,$reg);
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
if($post){
    try {
        switch($page){
            case 'create': if(!$ec->createEvent($_POST))throw new RuntimeException('Creation failed.');flash('Event created successfully.');redirectTo('manage');
            case 'edit': $ec->updateEvent($id,$_POST);flash('Event updated successfully.');redirectTo('manage');
            case 'cancel': $ec->cancelEvent($id);flash('Event canceled. Existing registrations were preserved.');redirectTo('manage');
            case 'register': $titleBefore=$ec->getEventDetails($id)['title'];$rc->registerForEvent($id,$_POST);$_SESSION['confirmation']=$titleBefore;redirectTo('confirmation');
            default: http_response_code(405);exit;
        }
    }catch(DomainException $e){$error=$e->getMessage();}catch(Throwable $e){error_log($e->getMessage());$error='The operation could not be completed. Please try again.';}
}
try {
    switch($page){
        case 'events': $events=$ec->getUpcomingEvents();$content=fn()=>(new EventListView())->displayEvents($events);$title='Upcoming events';break;
        case 'detail': $e=$ec->getEventDetails($id);if($e['status']!=='Active'||$e['event_date'].' '.$e['event_time']<=date('Y-m-d H:i:s'))throw new DomainException('This event is not available.');$title=$e['title'];$content=function()use($e){pageHeading('EVENT DETAILS',$e['title'],formatDate($e));?><section class="panel"><h2>Event information</h2><p>Location · <?=h($e['location'])?></p><p><?=h($e['available_seats'])?> of <?=h($e['capacity'])?> seats available</p><div class="actions"><?=linkTo('events','Back to events')?><?php if((int)$e['available_seats']>0)echo linkTo('register','Register for event',['id'=>$e['id']],'btn primary');else echo '<span class="status full">Fully booked</span>'; ?></div></section><?php };break;
        case 'register':$e=$ec->getEventDetails($id);if(status($e)!=='Active')throw new DomainException('This event is no longer open for registration.');$title='Register';$content=fn()=>(new RegistrationForm())->displayForm($e,$post?$_POST:[]);break;
        case 'confirmation': $confirmed=$_SESSION['confirmation']??null;unset($_SESSION['confirmation']);if(!$confirmed)redirectTo('events');$title='Registration confirmed';$content=fn()=>(new RegistrationForm())->showConfirmation($confirmed);break;
        case 'dashboard':case 'manage':case 'cancel': $events=$ec->getAllEvents();$title=$page==='dashboard'?'Dashboard':'Manage events';$content=fn()=>renderManage($events,$page==='dashboard');break;
        case 'create':$title='Create event';$content=fn()=>(new EventForm())->displayForm($post?$_POST:[]);break;
        case 'edit':$e=$ec->getEventDetails($id);if($e['status']!=='Active')throw new DomainException('Canceled events cannot be edited.');$title='Update event';$data=$post?array_replace($e,$_POST,['id'=>$id]):$e;$content=fn()=>(new EventForm())->displayForm($data,true);break;
        case 'participants':$data=$rc->getParticipantList($id);$title='Participants';$content=fn()=>(new ParticipantListView())->displayParticipantList($data);break;
        case 'seats':$data=$rc->getSeatAvailability($id);$title='Seat availability';$content=fn()=>(new SeatAvailabilityView())->displaySeatInformation($data);break;
        default:http_response_code(404);$title='Not found';$content=fn()=>pageHeading('404','Page not found','Choose a page from the navigation.');
    }
    layout($title,$admin,$content,$message,$error);
}catch(DomainException $e){http_response_code(404);layout('Unavailable',$admin,fn()=>pageHeading('EVENTFLOW','Unavailable',$e->getMessage()));}catch(Throwable $e){error_log($e->getMessage());http_response_code(500);layout('Error',$admin,fn()=>pageHeading('EVENTFLOW','Something went wrong','Please try again later.'));}
