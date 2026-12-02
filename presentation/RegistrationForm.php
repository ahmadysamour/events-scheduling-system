<?php
declare(strict_types=1);
class RegistrationForm {
    public function displayForm(array $event,array $data=[]): void {
        pageHeading('PARTICIPANT / REGISTRATION','Reserve your seat',$event['title']); ?><div class="split"><section class="panel form-panel"><h2>Participant information</h2><form method="post" action="<?=h(url('register',['id'=>$event['id']]))?>"><?=csrfField()?><label for="participant_name">Full name</label><input id="participant_name" name="participant_name" required maxlength="150" autocomplete="name" value="<?=h($data['participant_name']??'')?>"><label for="email">Email address</label><input id="email" name="email" type="email" required maxlength="254" autocomplete="email" value="<?=h($data['email']??'')?>"><p class="muted">Your name and email are used to manage your event registration.</p><div class="actions"><?=linkTo('detail','Back',['id'=>$event['id']])?><button class="btn primary" type="submit">Confirm registration</button></div></form></section><aside class="panel"><span class="eyebrow">EVENT SUMMARY</span><h2><?=h($event['title'])?></h2><p><?=h(formatDate($event))?></p><p><?=h($event['location'])?></p><span class="status active"><?=h($event['available_seats'])?> seats remaining</span></aside></div><?php
    }
    public function showConfirmation(string $title): void { ?><section class="panel confirmation"><div class="checkmark">✓</div><h1>You're registered!</h1><p>Your seat for <strong><?=h($title)?></strong> has been reserved successfully.</p><?=linkTo('events','Explore more events',[],'btn primary')?></section><?php }
}
