<?php
use App\Services\Commercial\Campaigns;
use App\Services\Security\Csrf;
use App\Support\Flash;

$e = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$number = static fn($value, int $decimals = 2) => $value === null ? '—' : number_format((float)$value, $decimals, ',', '.');
$metrics = [
    'requests'=>'Richieste', 'qualified'=>'Qualificate', 'held'=>'Appuntamenti svolti', 'quoted'=>'Preventivi',
    'won'=>'Acquisite', 'paid'=>'Incassi verificati', 'lost'=>'Perse', 'margin'=>'Margine €',
    'cost'=>'Costo €', 'hours'=>'Ore totali', 'hourly'=>'Netto €/ora', 'avg_response'=>'Risposta min',
];
$selected = is_string($_GET['edit'] ?? null) && isset(Campaigns::all()[$_GET['edit']]) ? $_GET['edit'] : '';
$csrf = Csrf::token();
?>
<div class="space-y-6">
    <div class="flex flex-wrap gap-3 justify-between items-center">
        <h1 class="text-2xl font-black">Risultati campagne</h1>
        <a href="/admin/commercial">Torna alle pratiche</a>
    </div>
    <?php if ($message=Flash::pull('commercial_result')): ?><p class="info-card" role="status"><?= $e($message) ?></p><?php endif ?>
    <form method="get" class="flex flex-wrap items-end gap-3">
        <input type="hidden" name="report" value="campaigns">
        <label>Mese di apertura delle pratiche<input class="form-input" type="month" name="month" value="<?= $e($month) ?>" required></label>
        <button class="btn-primary">Mostra</button>
        <a class="btn-outline" href="/admin/commercial?report=csv&amp;month=<?= $e($month) ?>">Scarica CSV aggregato</a>
    </form>
    <div class="grid gap-3 md:grid-cols-4">
        <?php foreach (['requests'=>'Richieste uniche','won'=>'Lavori acquisiti','paid'=>'Incassi verificati','hourly'=>'Margine netto €/ora'] as $field=>$label): ?>
            <div class="info-card">
                <p class="text-sm"><?= $label ?></p>
                <strong class="text-2xl"><?= $number($total[$field],$field==='hourly'?2:0) ?></strong>
            </div>
        <?php endforeach ?>
    </div>
    <p class="text-sm">Il mese segue la prima richiesta. Gli esiti si aggiornano anche dopo la fine del mese.
        Contiamo una sola pratica principale, escludendo copie della chat, recessi, schede collegate e archiviate.
        Un passaggio a WhatsApp indica che il sito ha preparato il collegamento. L’invio resta da verificare.
        Gli incassi richiedono un riscontro manuale in contabilità.</p>
    <?php if ($canEditCosts): ?>
        <details id="costi" class="info-card" <?= $selected!==''?'open':'' ?>>
            <summary class="font-bold cursor-pointer">Registra tempi e costi del mese</summary>
            <p class="my-3 text-sm">Salva il totale mensile per codice, sostituendo il valore precedente. Includi anche campagne senza richieste. Indica zero per una campagna gratuita. I minuti di preparazione si sommano ai minuti sulle pratiche.</p>
            <form method="post" action="/admin/commercial" class="grid gap-3 md:grid-cols-2">
                <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                <input type="hidden" name="month" value="<?= $e($month) ?>">
                <input type="hidden" name="action" value="campaign_cost">
                <label style="min-width:0">Campagna · <?= $e($month) ?>
                    <select class="form-select" name="campaign" style="max-width:100%" required>
                        <option value="">Scegli un codice</option>
                        <?php foreach (Campaigns::labels() as $code=>$label): if ($code==='ND') continue; ?>
                            <option value="<?= $e($code) ?>" <?= $selected===$code?'selected':'' ?>><?= $e($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label>Costo complessivo (€)<input type="text" inputmode="decimal" class="form-input" name="cost" required value="<?= $e($codes[$selected]['cost']??'') ?>"></label>
                <label>Minuti di preparazione<input type="number" class="form-input" name="production_minutes" min="0" max="999999" required value="<?= $e($codes[$selected]['production_minutes']??0) ?>"></label>
                <button class="btn-primary">Salva il totale del mese</button>
            </form>
        </details>
    <?php endif ?>
    <?php if (!$codes): ?>
        <p class="info-card">Nessuna richiesta o spesa registrata per il mese scelto.</p>
    <?php else: ?>
        <p class="text-sm">Margine netto orario = (margine dei lavori acquisiti − costi della campagna) ÷ ore totali.
            Il trattino indica dati mancanti o un rapporto non calcolabile. Le ore comprendono anche le richieste perse.
            I codici ND indicano origine sconosciuta. La risposta media considera solo le prime risposte registrate.</p>
        <?php foreach (['Codice'=>$codes,'Campagna'=>$campaigns,'Canale'=>$channels] as $group=>$items): ?>
            <section class="info-card space-y-3">
                <h2 class="font-bold"><?= $group ?></h2>
                <div style="overflow-x:auto" role="region" aria-label="Risultati per <?= $e(strtolower($group)) ?>" tabindex="0">
                    <table class="text-sm w-full" style="font-variant-numeric:tabular-nums">
                        <thead>
                            <tr><th scope="col" class="text-left"><?= $group ?></th>
                            <?php foreach ($metrics as $text): ?><th scope="col" class="p-3 text-right"><?= $text ?></th><?php endforeach ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $label=>$row): ?>
                            <tr>
                                <th scope="row" class="text-left py-3" style="min-width:11rem">
                                    <?php if ($group==='Codice'): ?>
                                        <a href="/admin/commercial?campaign=<?= $e($label) ?>"><?= $e($label) ?></a>
                                        <small class="block"><?= $e($row['theme'].' · '.$row['channel']) ?></small>
                                        <?php if ($canEditCosts && $label!=='ND'): ?>
                                            <a class="text-xs underline" href="?report=campaigns&amp;month=<?= $e($month) ?>&amp;edit=<?= $e($label) ?>#costi">Modifica costi</a>
                                        <?php endif ?>
                                    <?php else: ?><?= $e($label) ?><?php endif ?>
                                </th>
                                <?php foreach ($metrics as $field=>$_): ?>
                                    <td class="p-3 text-right"><?= $number($row[$field],in_array($field,['cost','hours','margin','hourly'],true)?2:0) ?></td>
                                <?php endforeach ?>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach ?>
    <?php endif ?>
</div>
