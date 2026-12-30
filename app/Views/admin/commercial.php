<?php
use App\Services\Ai\VerifiedKnowledge;
use App\Services\Commercial\CaseQueue;
use App\Services\Commercial\Campaigns;
use App\Services\Security\Csrf;
use App\Support\Flash;
$csrf = Csrf::token();
$origins = Campaigns::labels();
$e = static fn($s)=>htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$options = static function(array $items,$selected) use($e): void {
    foreach ($items as $v=>$label) echo '<option value="'.$e($v).'" '.((string)$selected===(string)$v?'selected':'').'>'.$e($label).'</option>';
};
?>
<div class="space-y-6 cms-cases">
<div class="flex flex-wrap gap-3 items-center justify-between">
    <h1 class="text-2xl font-black">Pratiche commerciali</h1>
    <a class="btn-primary" href="/admin/commercial?report=campaigns">Risultati campagne</a>
</div>
<?php if ($msg=Flash::pull('commercial_result')): ?><p role="status" class="info-card"><?= $e($msg) ?></p><?php endif ?>
<form method="get" class="flex flex-wrap gap-3 items-end cms-case-filter">
    <label>Cerca nome, recapito o pratica<input type="search" class="form-input" name="q" value="<?= $e($filters['q']) ?>"></label>
    <label>Reparto<select class="form-select" name="sector"><?php $options([''=>'Tutti']+VerifiedKnowledge::SECTORS,$filters['sector']) ?></select></label>
    <label>Stato<select class="form-select" name="stage"><?php $options([''=>'Tutti gli attivi']+CaseQueue::STAGES,$filters['stage']) ?></select></label>
    <label>Origine<select class="form-select" name="campaign"><?php $options([''=>'Tutte']+$origins,$filters['campaign']) ?></select></label>
    <button class="btn-primary">Filtra</button><a href="/admin/commercial">Azzera</a>
</form>
<div class="grid gap-3 md:grid-cols-4 cms-kpi">
<?php foreach (['total'=>'Pratiche principali','qualified'=>'Qualificate','quoted'=>'Preventivi','won'=>'Acquisite','overdue'=>'Scadute o ferme','response_minutes'=>'Prima risposta media (min)','minutes'=>'Lavoro (min)','hourly'=>'Margine acquisito (€/h)'] as $k=>$label): ?>
    <div class="info-card"><p class="text-sm"><?= $label ?></p><strong class="text-2xl"><?= $e($stats[$k]??(in_array($k,['hourly','response_minutes'])?'—':'0')) ?></strong></div>
<?php endforeach ?>
</div>
<details class="cms-help">
    <summary>Come leggere i numeri e unire le pratiche</summary>
    <p>Il riepilogo segue i filtri. Una pratica aperta è ferma alla scadenza o dopo 48 ore senza aggiornamenti.</p>
    <p>Per unire più canali, inserisci nella seconda scheda il codice della principale. Cerca il codice per ritrovarle entrambe. Registra tempo e margine sulla principale.</p>
</details>
<?php foreach ($rows as $item): $ref=$item['channel'].'-'.$item['id']; ?>
<details class="info-card cms-case">
    <summary>
        <span><strong><?= $e($item['name']?:'Senza nome') ?></strong><small><?= $e($ref.' · '.$item['created_at']) ?></small></span>
        <span><?= $e(CaseQueue::STAGES[$item['stage']]) ?><small><?= $e($item['origin']) ?></small></span>
        <span><?= $e($item['owner']?:'Da assegnare') ?><small><?= $item['due_at']?'Scadenza '.$e($item['due_at']):'Senza scadenza' ?></small></span>
    </summary>
    <p class="my-3"><?= $e($item['email'].' '.$item['phone']) ?></p>
    <?php if ($item['channel']==='chat'): ?><strong><?= $item['permission']?'Ricontatto accettato per questa richiesta':'Ricontatto non autorizzato in chat' ?></strong><?php endif ?>
    <p class="my-3"><?= nl2br($e($item['note'])) ?></p>
    <form method="post" class="grid gap-3 md:grid-cols-3">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="ref" value="<?= $e($ref) ?>">
        <label>Reparto<select class="form-select" name="sector"><?php $options(VerifiedKnowledge::SECTORS,$item['sector']) ?></select></label>
        <label>Stato<select class="form-select" name="stage"><?php $options(CaseQueue::STAGES,$item['stage']) ?></select></label>
        <label style="min-width:0">Origine riferita dal cliente
            <select class="form-select" name="campaign_override" style="max-width:100%">
                <?php $options([''=>'Automatica · '.($origins[$item['campaign_code']] ?? 'ND')]+$origins,$item['campaign_override'] ?? '') ?>
            </select>
        </label>
        <label>Priorità<select class="form-select" name="priority"><?php $options([1=>'Alta',2=>'Normale',3=>'Bassa'],$item['priority']??2) ?></select></label>
        <?php foreach (['owner'=>'Incaricato','next_action'=>'Prossima azione','parent_ref'=>'Pratica principale','minutes_spent'=>'Minuti totali','margin'=>'Margine (€)'] as $key=>$name): ?>
        <label><?= $name ?><input class="form-input" name="<?= $key ?>" value="<?= $e($key==='minutes_spent' && !$item['time_recorded'] && !(int)$item[$key] ? '' : $item[$key]) ?>" <?= $key==='minutes_spent'?'type="number" min="0"':'' ?>></label>
        <?php endforeach ?>
        <label>Scadenza<input class="form-input" type="datetime-local" name="due_at" value="<?= $e(str_replace(' ','T',substr((string)$item['due_at'],0,16))) ?>"></label>
        <?php if ($item['responded_at']): ?><p>Prima risposta <?= $e($item['responded_at']) ?></p>
        <?php else: ?><label><input type="checkbox" name="responded" value="1"> Prima risposta data adesso</label><?php endif ?>
        <label><input type="checkbox" name="appointment_held" value="1" <?= $item['appointment_held'] || $item['held']?'checked':'' ?>> Appuntamento svolto</label>
        <label><input type="checkbox" name="payment_reconciled" value="1" <?= $item['payment_reconciled']?'checked':'' ?>> Incasso verificato in contabilità</label>
        <fieldset class="md:col-span-3 flex flex-wrap gap-3">
            <legend>Passaggi già avvenuti, anche se la pratica ha cambiato stato</legend>
            <label><input type="checkbox" name="was_qualified" value="1" <?= $item['was_qualified'] || $item['channel']==='chat' || in_array($item['stage'], ['qualified','quoted','won'],true)?'checked disabled':'' ?>> Qualificata</label>
            <label><input type="checkbox" name="was_quoted" value="1" <?= $item['was_quoted'] || $item['stage']==='quoted'?'checked disabled':'' ?>> Preventivo inviato</label>
        </fieldset>
        <button class="btn-primary">Salva pratica</button>
    </form>
</details>
<?php endforeach ?>
<?php if (!$rows): ?><p>Nessuna pratica con questi filtri.</p><?php endif ?>
<nav class="flex gap-5">
<?php foreach ([-1=>'Precedente',1=>'Successiva'] as $diff=>$label): if (($diff===1 && !$more) || ($diff===-1 && $page===1)) continue; ?>
<a href="?<?= $e(http_build_query($filters+['page'=>$page+$diff])) ?>"><?= $label ?></a>
<?php endforeach ?>
</nav>
</div>
