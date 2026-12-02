<?php
declare(strict_types=1);
class EventForm {
    public function displayForm(array $data=[],bool $editing=false): void {
        pageHeading('ORGANIZER / EVENTS',$editing?'Update event':'Create an event',$editing?'Update event information while preserving existing registrations.':'Enter the details for your next event.');
        ?><section class="panel form-panel"><form method="post" action="<?=h(url($editing?'edit':'create',$editing?['id'=>$data['id']]:[]))?>"><?=csrfField()?>
        <label for="title">Event title</label><input id="title" name="title" required maxlength="150" value="<?=h($data['title']??'')?>" placeholder="e.g. Web Development Workshop">
        <div class="fields"><div><label for="event_date">Date</label><input type="date" id="event_date" name="event_date" required min="<?=date('Y-m-d')?>" value="<?=h($data['event_date']??'')?>"></div><div><label for="event_time">Start time</label><input type="time" id="event_time" name="event_time" required value="<?=h(substr((string)($data['event_time']??''),0,5))?>"></div></div>
        <label for="location">Location</label><input id="location" name="location" required maxlength="255" value="<?=h($data['location']??'')?>" placeholder="e.g. Conference Hall">
        <label for="capacity">Seating capacity</label><input id="capacity" type="number" name="capacity" min="1" max="1000000" required value="<?=h($data['capacity']??'')?>" placeholder="50">
        <p class="muted">Available seats are calculated automatically.</p><div class="actions"><?=linkTo('manage','Cancel')?><button class="btn primary" type="submit"><?=$editing?'Save changes':'Create event'?></button></div></form></section><?php
    }
    public function requestConfirmation(int $id): void { ?><form method="post" action="<?=h(url('cancel',['id'=>$id]))?>" data-confirm="Cancel this event? Existing registration records will be preserved."><?=csrfField()?><button type="submit" class="btn danger small">Cancel</button></form><?php }
}
