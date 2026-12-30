<?php
use App\Services\Ai\VerifiedKnowledge;
use App\Services\Security\Csrf;
use App\Support\Flash;
$csrf=Csrf::token();
$e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<div class="space-y-6">
<h1 class="text-2xl font-black">Fonti della chat</h1>
<?php if ($msg=Flash::pull('commercial_result')): ?><p role="status" class="info-card"><?= $e($msg) ?></p><?php endif ?>
<p>Usa solo fonti autorizzate. La risposta viene mostrata alla lettera, con fonte e scadenza. Indica le condizioni complete. Una modifica con titolo, URL, lingua e reparto invariati rimette la fonte in bozza.</p>
<form method="post" class="info-card grid gap-3 md:grid-cols-2">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="action" value="draft">
    <label>Titolo<input name="title" maxlength="180" required class="form-input"></label>
    <label>Indirizzo pubblico HTTPS<input type="url" name="url" class="form-input" required></label>
    <label>Tipo<select name="origin" class="form-select"><option value="manual">Documento</option><option value="social">Social autorizzato</option><option value="offer">Offerta</option></select></label>
    <label>Lingua<select name="locale" class="form-select"><option value="it">Italiano</option><option value="en">Inglese</option></select></label>
    <label>Reparto<select name="sector" class="form-select"><?php foreach (VerifiedKnowledge::SECTORS as $k=>$name): ?><option value="<?= $k ?>"><?= $name ?></option><?php endforeach ?></select></label>
    <label>Frasi specifiche separate da virgola<input name="keywords" class="form-input" maxlength="500" required></label>
    <label>Inizio (ora locale)<input type="datetime-local" name="valid_from" class="form-input"></label>
    <label>Fine esclusa (ora locale)<input type="datetime-local" name="valid_until" class="form-input"></label>
    <label>Risposta e condizioni<textarea name="content" class="form-input" maxlength="1000" rows="4" required></textarea></label>
    <div><button class="btn-primary">Salva bozza</button></div>
</form>
<details class="info-card"><summary>Importa fino a 50 bozze JSON</summary>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="action" value="draft">
        <label>Elenco di fonti<textarea class="form-input" name="json" rows="6" required placeholder='[{"title":"Titolo","url":"https://example.org","origin":"social","locale":"it","sector":"tlc","keywords":"frase precisa","content":"Testo verificato","valid_from":"2027-01-01T10:00","valid_until":"2027-02-01T10:00"}]'></textarea></label>
        <button class="btn-primary">Importa in bozza</button>
    </form>
</details>
<?php foreach ($rows as $r): ?>
<article class="info-card space-y-3" style="overflow-wrap:anywhere">
    <h2 class="font-bold"><?= $e($r['title']) ?> · <?= ['draft'=>'Bozza','approved'=>'Approvata','withdrawn'=>'Ritirata'][$r['state']] ?>
    <?= $r['valid_until'] && $r['valid_until']<=date('Y-m-d H:i:s')?' · Scaduta':'' ?></h2>
    <p><?= $e(implode(' · ',[$r['locale'],$r['sector'],$r['origin'],$r['valid_from']??'Da subito',$r['valid_until']??'Senza scadenza'])) ?></p>
    <p><?= $e($r['keywords']) ?></p><p><?= nl2br($e($r['content'])) ?></p>
    <a class="underline" href="<?= $e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= $e($r['url']) ?></a>
    <form method="post" class="flex gap-3">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$r['source_id'] ?>">
        <input type="hidden" name="hash" value="<?= $e($r['content_hash']) ?>">
        <?php if ($r['state']!=='approved'): ?><button class="btn-primary" name="action" value="approve">Approva</button><?php endif ?>
        <?php if ($r['state']!=='withdrawn'): ?><button class="btn-secondary" name="action" value="withdraw">Ritira</button><?php endif ?>
    </form>
</article>
<?php endforeach ?>
</div>
