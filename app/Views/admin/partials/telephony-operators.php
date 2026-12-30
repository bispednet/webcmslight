<?php
use App\Services\Security\Csrf;
use App\Services\Telephony\Advisor;
use App\Services\Telephony\Operators;

$token=Csrf::token();
$escape=static fn($s): string=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$brand=$brands[$slug] ?? null;
$values=$form ?? $brand ?? [];
$needs=$form['needs'] ?? explode(',',$brand['needs'] ?? '');
$value=static fn(string $key): string=>$escape($values[$key] ?? '');
?>
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1>Operatori telefonici</h1>
        <a class="btn-outline" href="/admin/telephony">Tutte le offerte</a>
    </div>
    <?php if ($error): ?><p role="alert" class="card text-red-400"><?= $escape($error) ?></p><?php endif; ?>
    <?php if ($notice): ?><p role="status" class="card text-emerald-300"><?= $escape($notice) ?></p><?php endif; ?>
    <section class="card space-y-4">
        <h2 class="text-lg font-semibold">Marchi del negozio</h2>
        <p class="text-muted">Marchi già inclusi · <?= $escape(implode(', ',array_column(array_diff_key(Operators::all(),$brands),'name'))) ?></p>
        <?php foreach ($brands as $key=>$record): ?>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <strong><?= $escape($record['name']) ?></strong> · <?= Operators::STATES[$record['state']] ?>
                    <?php if ($record['state']==='active'): ?>
                        <?php foreach (['it','en'] as $lang): ?>
                            · <a class="text-cy underline" aria-label="<?= strtoupper($lang) ?> · <?= $escape($record['name']) ?> (nuova scheda)" hreflang="<?= $lang ?>" href="<?= $escape(Operators::path($lang,$key)) ?>" target="_blank" rel="noopener"><?= strtoupper($lang) ?> ↗</a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <a class="btn-outline" href="/admin/telephony?operators=1&amp;brand=<?= rawurlencode($key) ?>#operatore">Modifica <?= $escape($record['name']) ?></a>
            </div>
        <?php endforeach; ?>
        <?php if ($brand): ?><a href="/admin/telephony?operators=1#operatore" class="btn-outline">Nuovo operatore</a><?php endif; ?>
    </section>
    <form method="post" action="/admin/telephony" id="operatore" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= $token ?>">
        <input type="hidden" name="action" value="operator">
        <input type="hidden" name="operator_revision" value="<?= (int)($form['operator_revision'] ?? $brand['revision'] ?? 0) ?>">
        <section class="card space-y-4">
            <h2 class="text-lg font-semibold"><?= $brand ? 'Modifica operatore' : 'Nuovo operatore' ?></h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <label class="form-label">Nome pubblico
                    <input class="form-input" name="name" maxlength="70" required value="<?= $value('name') ?>">
                </label>
                <label class="form-label">Percorso dopo /telefonia/
                    <input class="form-input" name="slug" aria-describedby="dominio-operatore" placeholder="nome-operatore" maxlength="40" required <?= $brand?'readonly':'' ?> value="<?= $value('slug') ?>">
                </label>
                <label class="form-label">Sito ufficiale
                    <input class="form-input" type="url" name="url" aria-describedby="dominio-operatore" required maxlength="255" placeholder="https://www.operatore.it/" value="<?= $value('url') ?>">
                </label>
            </div>
            <p class="text-muted" id="dominio-operatore">Il percorso è definitivo. Inserisci la pagina iniziale del sito ufficiale per verificare le fonti nel CMS. Lascia i link fuori dai testi pubblici. Per le offerte Vodafone seleziona Fastweb.</p>
            <fieldset class="space-y-2">
                <legend class="font-semibold">Seleziona almeno un servizio</legend>
                <div class="flex flex-wrap gap-4">
                    <?php foreach (Advisor::labels('it') as $key=>$label): ?>
                        <label class="flex gap-2 items-center"><input type="checkbox" name="needs[]" value="<?= $escape($key) ?>" <?= in_array($key,$needs,true)?'checked':'' ?>><?= $escape($label) ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        </section>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach (['it'=>'Italiano','en'=>'Inglese'] as $lang=>$name): ?>
                <section class="card space-y-4">
                    <h2 class="text-lg font-semibold"><?= $name ?></h2>
                    <?php foreach (Operators::FIELDS as $key=>$label): $field=$key.'_'.$lang; ?>
                        <label class="form-label"><?= $label ?> (<?= strtoupper($lang) ?>)
                            <textarea name="<?= $field ?>" lang="<?= $lang ?>" rows="<?= $key==='advice' ? 5 : 2 ?>" required maxlength="<?= Operators::LIMITS[$key] ?>"><?= $value($field) ?></textarea>
                        </label>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
        </div>
        <p>Prima di pubblicare, verifica che il marchio sia disponibile in negozio e che il dominio sia quello ufficiale. La pubblicazione rende visibili entrambe le pagine.</p>
        <?php if (($brand['state'] ?? '')==='active'): ?>
            <p class="text-muted">Cambiare sito o sospendere il marchio rimette le sue offerte in bozza. Per pubblicarle di nuovo dovrai verificarle.</p>
        <?php endif; ?>
        <div class="flex flex-wrap gap-3">
            <?php if (($brand['state'] ?? '')!=='active'): ?>
                <button class="btn-outline" name="operator_action" value="draft">Salva bozza</button>
            <?php endif; ?>
            <button class="btn-primary" name="operator_action" value="active">Salva e pubblica</button>
            <?php if (($brand['state'] ?? '')==='active'): ?>
                <button type="submit" class="btn-outline" formnovalidate name="operator_action" value="suspended">Sospendi operatore</button>
            <?php endif; ?>
        </div>
    </form>
</div>
