<?php
declare(strict_types=1);
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function url(string $page, array $params=[]): string { return 'index.php?'.http_build_query(['page'=>$page]+$params); }
function linkTo(string $page,string $label,array $params=[],string $class='btn secondary'): string { return '<a class="'.h($class).'" href="'.h(url($page,$params)).'">'.h($label).'</a>'; }
function csrfField(): string { return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
function status(array $event): string { return $event['status']==='Canceled'?'Canceled':($event['event_date'].' '.$event['event_time']<=date('Y-m-d H:i:s')?'Past':((int)$event['available_seats']===0?'Full':'Active')); }
function formatDate(array $event): string { return date('D, d M Y · H:i',strtotime($event['event_date'].' '.$event['event_time'])); }
function pageHeading(string $eyebrow,string $title,string $description): void { ?><div class="page-heading"><span class="eyebrow"><?=h($eyebrow)?></span><h1><?=h($title)?></h1><p><?=h($description)?></p></div><?php }
function layout(string $title, bool $admin, callable $content, ?string $message=null, ?string $error=null): void {
    $signedIn=!empty($_SESSION['organizer']); $page=$_GET['page']??'events';
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($title)?> · EventFlow</title><link rel="stylesheet" href="assets/css/style.css"></head><body class="<?=$admin?'admin':'participant'?>">
    <?php if($admin): ?><aside class="sidebar"><a class="brand" href="<?=h(url('dashboard'))?>"><span class="logo">E</span><span>EventFlow<small>Organizer workspace</small></span></a><nav><small>WORKSPACE</small><?php foreach(['dashboard'=>'Dashboard','manage'=>'Manage events','create'=>'Create event'] as $key=>$label): ?><a class="<?=($page===$key?'selected':'')?>" href="<?=h(url($key))?>"><?=h($label)?></a><?php endforeach; ?><a href="<?=h(url('events'))?>">Participant portal ↗</a></nav><form method="post" action="<?=h(url('logout'))?>"><?=csrfField()?><button class="logout">Sign out</button></form></aside><?php endif; ?>
    <div class="shell"><header class="topbar"><a class="brand" href="<?=h(url($admin?'dashboard':'events'))?>"><?php if(!$admin): ?><span class="logo">E</span><?php endif; ?><span><?= $admin?'Organizer portal':'EventFlow' ?><small><?= $admin?'Events Scheduling System':'Discover. Connect. Participate.' ?></small></span></a><?php if(!$admin): ?><?=linkTo($signedIn?'dashboard':'login','Organizer portal ↗')?><?php else: ?><span class="avatar" title="Organizer">O</span><?php endif; ?></header><main class="content">
    <?php if($message): ?><div role="status" class="notice success"><?=h($message)?></div><?php endif; ?><?php if($error): ?><div role="alert" class="notice error"><?=h($error)?></div><?php endif; ?>
    <?php $content(); ?></main><footer>EventFlow · Events Scheduling System <span>Software Engineering Course Project</span></footer></div><script src="assets/js/app.js" defer></script></body></html><?php
}
