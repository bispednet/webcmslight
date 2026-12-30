<?php
use App\Services\Security\Csrf;
use App\Services\Telephony\Offers;
use App\Services\Telephony\Operators;

$operators = Operators::all();
$escape = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$euros = static fn(int $c): string => number_format($c/100,2,',','');
$date = static fn(string $d): string => implode('/',array_reverse(explode('-',substr($d,0,10))));
$token = Csrf::token();
$hidden = static function(string $action) use ($token,$item,$form): void { ?>
    <input type="hidden" name="csrf_token" value="<?= $token ?>">
    <input type="hidden" name="id" value="<?= (int)($item['id'] ?? 0) ?>">
    <input type="hidden" name="revision" value="<?= (int)($form['revision'] ?? $item['revision'] ?? 0) ?>">
    <input type="hidden" name="action" value="<?= $action ?>">
<?php };
?>
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1><?= $edit ? ($item ? 'Modifica offerta' : 'Nuova offerta') : 'Offerte telefoniche' ?></h1>
        <?php if ($item || $edit): ?>
            <a class="btn-outline" href="/admin/telephony">Tutte le offerte</a>
        <?php else: ?>
            <div class="flex flex-wrap gap-3">
                <a class="btn-outline" href="/admin/telephony?operators=1">Gestisci operatori</a>
                <a class="btn-primary" href="/admin/telephony?edit=1">Nuova offerta</a>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($error): ?><p role="alert" class="card text-red-400"><?= $escape($error) ?></p><?php endif; ?>
    <?php if ($notice): ?><p role="status" class="card text-emerald-300"><?= $escape($notice) ?></p><?php endif; ?>
    <?php if ($edit):
        $values = $form ?? $item ?? [];
        $value = static fn(string $key,string $default=''): string => $escape($values[$key] ?? $default);
        $selected = static fn(string $key,string $v): string => ($values[$key] ?? '')===$v ? 'selected' : '';
    ?>
    <?php if (!$item) require __DIR__.'/partials/telephony-import.php'; ?>
    <form method="post" action="/admin/telephony" class="space-y-6">
        <?php $hidden('draft') ?>
        <section class="card space-y-4">
            <h2 class="text-lg font-semibold">Operatore e validità</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <label class="form-label">Operatore
                    <?php if ($item): ?>
                        <input type="hidden" name="operator_slug" value="<?= $escape($item['operator_slug']) ?>">
                        <input class="form-input" readonly value="<?= $escape($operators[$item['operator_slug']]['name'] ?? $item['operator_slug']) ?>">
                    <?php else: ?>
                        <select class="form-select" name="operator_slug" required>
                            <option value="">Scegli operatore</option>
                            <?php foreach ($operators as $slug=>$brand): ?>
                                <option value="<?= $escape($slug) ?>" <?= $selected('operator_slug',$slug) ?>><?= $escape($brand['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </label>
                <label class="form-label">Codice stabile
                    <input class="form-input" name="code" title="Inizia con una lettera minuscola o un numero. Sono ammessi anche trattini e trattini bassi dopo il primo carattere." required maxlength="64" pattern="[a-z0-9][a-z0-9_\-]{0,63}" placeholder="es. mobile-01" value="<?= $value('code') ?>" <?= $item?'readonly':'' ?>>
                </label>
                <label class="form-label">Tipo
                    <select class="form-select" name="kind" required>
                        <?php foreach (Offers::KINDS as $key=>$label): ?><option value="<?= $key ?>" <?= $selected('kind',$key) ?>><?= $label ?></option><?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="form-label">Link pubblico alla scheda dell’offerta
                    <input class="form-input" type="url" name="source_url" aria-describedby="fonte-offerta" maxlength="1000" placeholder="https://" value="<?= $value('source_url') ?>">
                </label>
                <label class="form-label">In alternativa, codice del listino interno
                    <input class="form-input" name="internal_ref" aria-describedby="fonte-offerta" maxlength="80" minlength="4" placeholder="Es. LISTINO-2026-07" value="<?= $value('internal_ref') ?>">
                </label>
            </div>
            <p class="text-muted" id="fonte-offerta">Per un listino riservato lascia vuoto il link e indica solo il codice interno. Non inserire nomi di file, dati personali o URL privati. Il sito mostrerà la pagina iniziale dell’operatore.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="form-label">Primo giorno<input type="date" class="form-input" name="valid_from" required value="<?= $value('valid_from',Offers::today()) ?>"></label>
                <label class="form-label">Ultimo giorno incluso<input type="date" class="form-input" name="valid_until" required value="<?= $value('valid_until') ?>"></label>
            </div>
        </section>
        <section class="card space-y-4">
            <h2 class="text-lg font-semibold">Costo del periodo</h2>
            <p class="text-muted">Il totale somma la spesa iniziale e tutte le mensilità del periodo indicato. Inserisci importi in euro comprensivi di IVA e costi obbligatori.</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach (['monthly'=>'Al mese (€)','upfront'=>'Una tantum (€)'] as $key=>$label): ?>
                <label class="form-label"><?= $label ?><input class="form-input" inputmode="decimal" name="<?= $key ?>" required maxlength="9" placeholder="0,00" value="<?= $value($key, $item ? $euros((int)$item[$key.'_cents']) : '') ?>"></label>
                <?php endforeach; ?>
                <label class="form-label">Durata in mesi<input type="number" class="form-input" name="months" min="1" max="120" required value="<?= $value('months') ?>"></label>
            </div>
            <p>Per le rate sono ammesse solo mensilità costanti, tutto incluso e senza maxi rata finale. Specifica ogni condizione obbligatoria e, se applicabili, TAN, TAEG e finanziatore.</p>
        </section>
        <?php foreach (['it'=>'Italiano','en'=>'Inglese'] as $lang=>$name): ?>
        <section class="card space-y-4">
            <h2 class="text-lg font-semibold"><?= $name ?></h2>
            <?php if ($lang==='en'): ?><p class="text-muted" id="offerta-inglese">Compila tutti e tre i campi per mostrare l’offerta in inglese. Altrimenti lasciali vuoti.</p><?php endif; ?>
            <?php foreach (Offers::TEXTS as $field=>$label): $key=$field.'_'.$lang; ?>
                <label class="form-label"><?= $label ?> (<?= strtoupper($lang) ?>)
                    <?php if ($field==='title'): ?>
                        <input class="form-input" name="<?= $key ?>" lang="<?= $lang ?>" <?= $lang==='en'?'aria-describedby="offerta-inglese"':'' ?> maxlength="140" <?= $lang==='it'?'required':'' ?> value="<?= $value($key) ?>">
                    <?php else: ?>
                        <textarea name="<?= $key ?>" lang="<?= $lang ?>" <?= $lang==='en'?'aria-describedby="offerta-inglese"':'' ?> rows="3" maxlength="1600" <?= $lang==='it'?'required':'' ?>><?= $value($key) ?></textarea>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
        </section>
        <?php endforeach; ?>
        <p>Salvando la bozza, l’eventuale versione pubblicata viene rimossa fino alla nuova approvazione.</p>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn-primary">Salva bozza</button>
            <a class="btn-outline" href="/admin/telephony<?= $item ? '?id='.(int)$item['id'] : '' ?>">Annulla</a>
        </div>
    </form>
    <?php elseif ($item): $id=(int)$item['id']; $private=($item['internal_ref'] ?? '')!==''; $validSource=Offers::official($item['operator_slug'],$item['source_url'],$private); ?>
        <section class="card space-y-4">
            <div class="flex items-center justify-between">
                <strong><?= $escape($operators[$item['operator_slug']]['name'] ?? $item['operator_slug']) ?> · <?= Offers::KINDS[$item['kind']] ?> · <?= $escape($item['code']) ?></strong>
                <span><?= Offers::label($item) ?> · Revisione <?= (int)$item['revision'] ?></span>
            </div>
            <p>Dal <?= $date($item['valid_from']) ?> al <?= $date($item['valid_until']) ?> incluso, ora di Roma.</p>
            <p class="text-lg"><strong><?= $euros(Offers::total($item)) ?> € in <?= (int)$item['months'] ?> mesi</strong>
                · <?= $euros((int)$item['upfront_cents']) ?> € una tantum + <?= (int)$item['months'] ?> × <?= $euros((int)$item['monthly_cents']) ?> €</p>
            <?php foreach (['it','en'] as $lang): if (!$item['title_'.$lang]) continue; ?>
                <div lang="<?= $lang ?>" class="space-y-2">
                    <h2 class="text-lg font-semibold"><?= strtoupper($lang) ?> · <?= $escape($item['title_'.$lang]) ?></h2>
                    <p class="whitespace-pre-wrap"><?= $escape($item['description_'.$lang]) ?></p>
                    <p class="whitespace-pre-wrap"><?= $escape($item['requirements_'.$lang]) ?></p>
                </div>
            <?php endforeach; ?>
            <?php if (!$item['title_en']): ?><p class="text-muted">Disponibile solo in italiano.</p><?php endif; ?>
            <?php if ($private): ?><p>Listino riservato · <?= $escape($item['internal_ref']) ?> (solo CMS)</p><?php endif; ?>
            <?php if (!isset($operators[$item['operator_slug']])): ?>
                <p class="text-red-400">Operatore sospeso. Pubblica prima la scheda dell’operatore.</p>
            <?php elseif ($validSource): ?>
                <a class="text-cy underline" href="<?= $escape($item['source_url']) ?>" rel="noreferrer noopener" target="_blank"><?= $private?'Sito dell’operatore':'Controlla la fonte ufficiale' ?> ↗</a>
            <?php else: ?><p class="text-red-400">Verifica il link alla fonte ufficiale.</p><?php endif; ?>
            <?php if ($item['feed_version']): ?><p>Ultima versione importata dal file · <?= (int)$item['feed_version'] ?></p><?php endif; ?>
            <?php if ($item['checked_at']): ?><p>Verifica in negozio · <?= $date($item['checked_at']) ?> alle <?= $escape(substr($item['checked_at'],11,5)) ?></p><?php endif; ?>
        </section>
        <?php if ($item['state']==='draft' && $item['valid_until']>=Offers::today() && $validSource): ?>
            <form method="post" action="/admin/telephony" class="card space-y-4">
                <?php $hidden('approve') ?>
                <h2 class="text-lg font-semibold">Autorizzazione alla pubblicazione</h2>
                <label class="flex gap-2"><input type="checkbox" name="in_store" required value="1">Ho verificato che il negozio può vendere questa offerta nel periodo indicato.</label>
                <label class="flex gap-2"><input type="checkbox" name="verified" required value="1">Ho verificato la fonte, le date, il totale del periodo e le condizioni in ogni lingua presente.</label>
                <?php if ($private): ?>
                    <label class="flex gap-2"><input type="checkbox" name="document_verified" required value="1">Ho confrontato la proposta con il listino indicato e verificato che i testi pubblici non contengano riferimenti riservati.</label>
                <?php endif; ?>
                <?php if ($item['kind']==='installment'): ?>
                    <label class="flex gap-2"><input type="checkbox" name="terms" required value="1">Le rate sono costanti e includono ogni costo obbligatorio. Ho indicato TAN, TAEG e finanziatore dove applicabili. Non è prevista una maxi rata finale.</label>
                <?php endif; ?>
                <button class="btn-primary">Approva per il periodo indicato</button>
            </form>
        <?php endif; ?>
        <div class="flex flex-wrap gap-3">
            <a class="btn-outline" href="/admin/telephony?id=<?= $id ?>&amp;edit=1">Modifica come bozza</a>
            <?php if ($item['state']!=='withdrawn'): ?>
                <form method="post" action="/admin/telephony">
                    <?php $hidden('withdraw') ?>
                    <button class="btn-outline"><?= $item['state']==='draft' ? 'Ritira bozza' : 'Ritira dal sito' ?></button>
                </form>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p class="text-muted">Le offerte importate richiedono una verifica in negozio. Il sito mostra solo quelle approvate, dal primo all’ultimo giorno di validità.</p>
        <?php
        $listUrl = static function(int $number,string $filter) use ($operator,$escape): string {
            $params=array_filter(['operator'=>$operator,'state'=>$filter,'page'=>$number>1?$number:null]);
            return '/admin/telephony'.($params ? '?'.$escape(http_build_query($params)) : '');
        };
        ?>
        <form class="cms-filter" action="/admin/telephony" method="get" aria-label="Filtra le offerte">
            <label class="form-label">Operatore
                <select class="form-select" name="operator">
                    <option value="">Tutti gli operatori</option>
                    <?php foreach ($brands as $code=>$name): ?>
                        <option value="<?= $escape($code) ?>" <?= $operator===$code?'selected':'' ?>><?= $escape($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-label">Stato
                <select class="form-select" name="state">
                    <?php foreach (Offers::FILTERS as $code=>$name): ?>
                        <option value="<?= $code ?>" <?= $state===$code?'selected':'' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn-primary">Filtra</button>
            <?php if ($operator!=='' || $state!==''): ?><a href="/admin/telephony">Azzera filtri</a><?php endif; ?>
        </form>
        <div class="flex flex-wrap gap-3">
            <a class="btn-outline" href="<?= $listUrl(1,'draft') ?>">Bozze · <?= $drafts ?></a>
            <a class="btn-outline" href="<?= $listUrl(1,'expiring') ?>">Approvate in scadenza entro 7 giorni · <?= $expiring ?></a>
        </div>
        <?php if (!$items): ?>
            <p class="card"><?= $operator!=='' || $state!=='' ? 'Nessuna offerta per questi filtri.' : 'Nessuna offerta. Puoi creare una bozza o importare un file autorizzato.' ?></p>
        <?php else: ?>
            <p class="text-muted" role="status">Offerte <?= $offset+1 ?>–<?= $offset+count($items) ?> di <?= $total ?> · Pagina <?= $page ?> di <?= $last ?></p>
        <?php endif; ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($items as $entry): ?>
                <a class="card space-y-2" href="/admin/telephony?id=<?= (int)$entry['id'] ?>">
                    <div class="flex items-center justify-between"><strong><?= $escape($brands[$entry['operator_slug']] ?? $entry['operator_slug']) ?></strong><span><?= Offers::label($entry) ?></span></div>
                    <h2 class="text-lg font-semibold text-cy"><?= $escape($entry['title_it']) ?></h2>
                    <p><?= Offers::KINDS[$entry['kind']] ?> · <?= $euros(Offers::total($entry)) ?> € in <?= (int)$entry['months'] ?> mesi</p>
                    <p class="text-muted"><?= $escape($entry['code']) ?> · Scadenza <?= $date($entry['valid_until']) ?></p>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if ($last>1): ?>
        <nav class="cms-pages" aria-label="Pagine offerte">
            <?php if ($page>1): ?><a href="<?= $listUrl($page-1,$state) ?>" rel="prev">← Precedenti</a><?php endif; ?>
            <span aria-current="page">Pagina <?= $page ?> di <?= $last ?></span>
            <?php if ($page<$last): ?><a href="<?= $listUrl($page+1,$state) ?>" rel="next">Successive →</a><?php endif; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
