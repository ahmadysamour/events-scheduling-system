<?php
declare(strict_types=1);
class SeatAvailabilityView {
    public function displaySeatInformation(array $data): void {
        pageHeading('ORGANIZER / CAPACITY','Seat availability',$data['event']['title']); ?><section class="panel"><div class="metrics"><?php foreach(['Capacity'=>'capacity','Registered'=>'registered','Available seats'=>'available'] as $label=>$key): ?><div class="metric"><small><?=h($label)?></small><strong><?=h($data[$key])?></strong></div><?php endforeach; ?></div><div class="seat-info"><span>Occupancy</span><strong><?=round($data['registered']/$data['capacity']*100)?>%</strong></div><div class="bar"><i style="width:<?=round($data['registered']/$data['capacity']*100,2)?>%"></i></div><p class="muted"><?=$data['available']===0?'Fully booked.':'Seats remain available, subject to event eligibility.'?></p><div class="actions"><?=linkTo('manage','Back to events')?></div></section><?php
    }
}
