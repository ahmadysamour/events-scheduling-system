<?php
declare(strict_types=1);
class ParticipantListView {
    public function displayParticipantList(array $data): void {
        pageHeading('ORGANIZER / PARTICIPANTS','Participant list',$data['event']['title']); ?><section class="panel"><div class="section-heading"><h2>Registered participants</h2><span class="status active"><?=h($data['total'])?> registered</span></div><?php if(!$data['records']): ?><p class="empty">No participants have registered yet.</p><?php else: ?><div class="table-scroll"><table><thead><tr><th>ID</th><th>Participant</th><th>Email</th><th>Registered at</th></tr></thead><tbody><?php foreach($data['records'] as $row): ?><tr><td><?=h($row['id'])?></td><td><?=h($row['participant_name'])?></td><td><?=h($row['email'])?></td><td><?=h($row['registered_at'])?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?><div class="actions"><?=linkTo('manage','Back to events')?></div></section><?php
    }
}
