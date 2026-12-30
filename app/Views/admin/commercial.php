<?php
use App\Services\Ai\VerifiedKnowledge;
use App\Services\Commercial\CaseQueue;
use App\Services\Security\Csrf;
use App\Support\Flash;
$csrf = Csrf::token();
$e = static fn($s)=>htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$options = static function(array $items,$selected) use($e): void {
    foreach ($items as $v=>$label) echo '<option value="'.$e($v).'" '.((string)$selected===(string)$v?'selected':'').'>'.$e($label).'</option>';
};
?>
<div class="space-y-6">
<h1 class="text-2xl font-black">Pratiche commerciali</h1>
<?php if ($msg=Flash::pull('commercial_result')): ?><p role="status" class="info-card"><?= $e($msg) ?></p><?php endif ?>
<form method="get" class="flex flex-wrap gap-3 items-end">
    <label>Cerca nome, recapito o pratica<input type="search" class="form-input" name="q" value="<?= $e($filters['q']) ?>"></label>
    <label>Reparto<select class="form-select" name="sector"><?php $options([''=>'Tutti']+VerifiedKnowledge::SECTORS,$filters['sector']) ?></select></label>
    <label>Stato<select class="form-select" name="stage"><?php $options([''=>'Tutti gli attivi']+CaseQueue::STAGES,$filters['stage']) ?></select></label>
    <button class="btn-primary">Filtra</button><a href="/admin/commercial">Azzera</a>
</form>
<div class="grid gap-3 md:grid-cols-4">
<?php foreach (['total'=>'Pratiche principali','qualified'=>'Qualificate','quoted'=>'Preventivi','won'=>'Acquisite','overdue'=>'Scadute o ferme','response_minutes'=>'Prima risposta media (min)','minutes'=>'Lavoro (min)','hourly'=>'Margine acquisito (€/h)'] as $k=>$label): ?>
    <div class="info-card"><p class="text-sm"><?= $label ?></p><strong class="text-2xl"><?= $e($stats[$k]??(in_array($k,['hourly','response_minutes'])?'—':'0')) ?></strong></div>
<?php endforeach ?>
</div>
<p class="text-sm">I conteggi seguono i filtri. Una pratica aperta è ferma dopo 48 ore senza aggiornamenti o alla scadenza. Per riunire più canali inserisci nella seconda scheda il codice della principale. Cerca il codice per ritrovare tutte le schede collegate. Registra tempo e margine complessivi sulla principale.</p>
<?php foreach ($rows as $item): $ref=$item['channel'].'-'.$item['id']; ?>
<details class="info-card" style="overflow-wrap:anywhere">
    <summary class="cursor-pointer font-bold"><?= $e(implode(' · ',[$ref,$item['created_at'],$item['name']?:'Senza nome',CaseQueue::STAGES[$item['stage']],$item['owner']?:'Da assegnare'])) ?>
        <?= $item['due_at']?' · '.$e($item['due_at']):'' ?></summary>
    <p class="my-3"><?= $e($item['email'].' '.$item['phone']) ?></p>
    <?php if ($item['channel']==='chat'): ?><strong><?= $item['permission']?'Ricontatto accettato per questa richiesta':'Ricontatto non autorizzato in chat' ?></strong><?php endif ?>
    <p class="my-3"><?= nl2br($e($item['note'])) ?></p>
    <form method="post" class="grid gap-3 md:grid-cols-3">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="ref" value="<?= $e($ref) ?>">
        <label>Reparto<select class="form-select" name="sector"><?php $options(VerifiedKnowledge::SECTORS,$item['sector']) ?></select></label>
        <label>Stato<select class="form-select" name="stage"><?php $options(CaseQueue::STAGES,$item['stage']) ?></select></label>
        <label>Priorità<select class="form-select" name="priority"><?php $options([1=>'Alta',2=>'Normale',3=>'Bassa'],$item['priority']??2) ?></select></label>
        <?php foreach (['owner'=>'Incaricato','next_action'=>'Prossima azione','parent_ref'=>'Pratica principale','minutes_spent'=>'Minuti totali','margin'=>'Margine (€)'] as $key=>$name): ?>
        <label><?= $name ?><input class="form-input" name="<?= $key ?>" value="<?= $e($item[$key]) ?>" <?= $key==='minutes_spent'?'type="number" min="0"':'' ?>></label>
        <?php endforeach ?>
        <label>Scadenza<input class="form-input" type="datetime-local" name="due_at" value="<?= $e(str_replace(' ','T',substr((string)$item['due_at'],0,16))) ?>"></label>
        <?php if ($item['responded_at']): ?><p>Prima risposta <?= $e($item['responded_at']) ?></p>
        <?php else: ?><label><input type="checkbox" name="responded" value="1"> Prima risposta data adesso</label><?php endif ?>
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
