<?php
use App\Core\View;
use App\Services\Commercial\Campaigns;
use App\Services\Telephony\Advisor;
use App\Services\Telephony\Energy;
use App\Support\I18n;

$e=static fn(string $s)=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$contact=I18n::localizedUrl('/contatti',$locale);
$book=I18n::localizedUrl('/appuntamenti',$locale);
$params=['service'=>'EN']+Advisor::campaign('EN');
?>
<div class="mobile-shop energy-shop">
    <section class="phone-start tech-grid" id="consiglio">
        <div class="phone-intro">
            <p class="section-label"><?= $en?'Energy advice · Piombino' :'Consulenza in negozio' ?></p>
            <h1 class="font-display"><?= $en?'Electricity':'Luce e gas' ?><br> <span><?= $en?'and gas':'a Piombino' ?></span></h1>
            <p><?= $en?'Bring your latest bill, even on your phone. We’ll go through usage, fixed charges and your next renewal.':'Porta l’ultima bolletta, anche sul telefono. Vediamo insieme consumi, costi fissi e prossima scadenza.' ?></p>
            <nav class="phone-trail" aria-label="<?= $en?'Find us':'Dove trovarci' ?>">
                <a href="<?= $e(Campaigns::carry(I18n::localizedUrl('/dove',$locale))) ?>">Via Pascoli 2 →</a>
                <a href="tel:+39056531136"><?= $en?'Call':'Chiama' ?> 0565 31136</a>
            </nav>
        </div>
        <form class="phone-advisor" action="<?= $contact ?>" method="get" aria-label="<?= $en?'Energy advice':'Consulenza energia' ?>">
            <?php foreach ($params as $key=>$v): ?>
                <input type="hidden" name="<?= $e($key) ?>" value="<?= $e($v) ?>">
            <?php endforeach ?>
            <fieldset>
                <legend class="font-display"><?= $en?'What do you need help with?':'Di cosa hai bisogno?' ?></legend>
                <div class="phone-picks">
                    <?php foreach (Energy::supplies($en) as $key=>$text): ?>
                        <label>
                            <input type="radio" name="utenza" value="<?= $key ?>" <?= $key==='both'?'checked':'' ?>>
                            <span><?= $e($text) ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
            </fieldset>
            <label class="phone-provider">
                <span><?= $en?'I want to':'Vorrei' ?></span>
                <select name="motivo">
                    <?php foreach (Energy::needs($en) as $key=>$text): ?>
                        <option value="<?= $key ?>"><?= $e($text) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <div class="phone-actions">
                <button class="btn-primary" type="submit" formaction="<?= $book ?>"><?= $en?'Book a visit':'Prenota in negozio' ?></button>
                <button class="btn-outline" type="submit"><?= $en?'Ask for advice':'Chiedi consiglio' ?></button>
            </div>
        </form>
    </section>
    <section id="fornitori">
        <h2 class="font-display"><?= $en?'Who sends your bill?':'Chi ti manda la bolletta?' ?></h2>
        <p><?= $en?'Select your current supplier to ask our team about your bill.':'Scegli il tuo fornitore attuale per chiedere una verifica al banco.' ?></p>
        <nav class="energy-brands" aria-label="<?= $en?'Current supplier':'Fornitore attuale' ?>">
            <?php foreach (Energy::SUPPLIERS as $slug=>$name):
                $href=$contact.'?'.http_build_query(['fornitore'=>$slug,'motivo'=>'bill']+$params,'','&',PHP_QUERY_RFC3986); ?>
                <a href="<?= $e($href) ?>" class="energy-brand" data-supplier="<?= $slug ?>">
                    <span aria-hidden="true"><?php View::renderPartial('public/partials/provider-mark',compact('slug','name')) ?></span>
                    <span><?= $e($name) ?> <span aria-hidden="true">→</span></span>
                </a>
            <?php endforeach ?>
        </nav>
        <a class="phone-link" href="<?= $e($contact.'?'.http_build_query(['motivo'=>'bill']+$params)) ?>"><?= $en?'I have a different supplier':'Ho un altro fornitore' ?> →</a>
    </section>
</div>
