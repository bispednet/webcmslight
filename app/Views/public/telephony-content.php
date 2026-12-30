<?php
use App\Core\View;
use App\Services\Commercial\Campaigns;
use App\Services\Telephony\Advisor;
use App\Services\Telephony\Guides;
use App\Services\Telephony\Operators;
use App\Support\I18n;

$en=$locale==='en';
$e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$money=static fn($c)=>number_format($c/100,2,$en?'.':',',$en?',':'.').' €';
$day=static fn($s)=>(new DateTimeImmutable($s))->format($en?'j M Y':'d/m/Y');
$needs=Advisor::labels($locale);
$chosen=$guide['needs'][0]??null;
$cta=$en?'Book a visit':'Prenota in negozio';
$operatorsHeading=$en?'Which provider?':'Quale operatore?';
$advicePath=I18n::localizedUrl('/contatti',$locale);
?>
<div class="mobile-shop">
    <?php if ($brand): ?>
        <nav class="phone-trail" aria-label="<?= $en?'You are here':'Percorso' ?>">
            <a href="<?= $e(Campaigns::carry($hub)) ?>">← <?= $en?'All providers':'Tutti gli operatori' ?></a>
            <span aria-current="page"><?= $e($brand['name']) ?></span>
        </nav>
    <?php endif ?>
    <section class="phone-start tech-grid" id="consiglio">
        <div class="phone-intro">
            <p class="section-label"><?= $en?'Multi-brand store · Piombino':'Negozio multibrand · Piombino' ?></p>
            <?php if ($brand): ?>
                <h1 class="font-display"><?= $e($brand['name']) ?><br> <span><?= $en?'in Piombino':'a Piombino' ?></span></h1>
                <p><?= $e($guide['services']) ?></p>
            <?php else: ?>
                <h1 class="font-display"><?= $en?'Mobile plans':'Telefonia' ?><br> <span><?= $en?'and phones':'a Piombino' ?></span></h1>
                <p><?= $en?'From your phone to home internet, TV and energy, we’ll help you work out the total cost.':'Telefono, internet, TV e luce. Ti aiutiamo a capire quanto spendi in tutto.' ?></p>
            <?php endif ?>
            <nav class="phone-trail" aria-label="<?= $en?'On this page':'In questa pagina' ?>">
                <a href="#offerte"><?= $en?'Plans and costs':'Offerte e costi' ?> ↓</a>
                <a href="<?= $brand?$e(Campaigns::carry($hub.'#dispositivi')):'#dispositivi' ?>"><?= $en?'Phones and accessories':'Smartphone e accessori' ?> <?= $brand?'→':'↓' ?></a>
            </nav>
        </div>
        <form class="phone-advisor" action="<?= $advicePath ?>" method="get" aria-label="<?= $en?'Speak to our team':'Chiedi al banco' ?>">
            <?php foreach (Advisor::campaign() as $key=>$v): ?>
                <input type="hidden" name="<?= $e($key) ?>" value="<?= $e($v) ?>">
            <?php endforeach ?>
            <fieldset>
                <legend class="font-display"><?= $en?'What would you like to compare?':'Cosa vuoi confrontare?' ?></legend>
                <div class="phone-picks">
                    <?php foreach ($needs as $key=>$value): ?>
                    <label>
                        <input type="checkbox" name="mobile[]" value="<?= $key ?>" <?= $chosen===$key?'checked':'' ?>>
                        <span><?= $e($value) ?></span>
                    </label>
                    <?php endforeach ?>
                </div>
            </fieldset>
            <div class="phone-networks">
            <label class="phone-provider phone-from">
                <span><?= $en?'Current network':'Gestore attuale' ?></span>
                <select name="attuale">
                    <option value=""><?= $en?'Optional':'Facoltativo' ?></option>
                    <?php foreach ($operators as $code=>$op): ?>
                        <option value="<?= $e($code) ?>"><?= $e($op['name']) ?></option>
                    <?php endforeach ?>
                    <option value="_other"><?= $en?'Other network':'Altro gestore' ?></option>
                    <option value="_new"><?= $en?'New number':'Nuovo numero' ?></option>
                </select>
            </label>
            <label class="phone-provider">
                <span><?= $en?'Interested in':'Mi interessa' ?></span>
                <select name="gestore">
                    <option value=""><?= $en?'Help me choose':'Da scegliere' ?></option>
                    <?php foreach ($operators as $code=>$op): ?>
                        <option value="<?= $e($code) ?>" <?= $slug===$code?'selected':'' ?>><?= $e($op['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            </div>
            <div class="phone-actions">
                <button class="btn-primary" type="submit" formaction="<?= I18n::localizedUrl('/appuntamenti',$locale) ?>"><?= $cta ?></button>
                <button class="btn-outline" type="submit"><?= $en?'Ask for advice':'Chiedi consiglio' ?></button>
            </div>
            <input type="hidden" name="service" value="MB">
        </form>
    </section>
    <?php if ($brand): ?>
    <section class="phone-guide">
        <div>
            <p class="section-label"><?= $en?'At the counter':'Al banco' ?></p>
            <h2 class="font-display"><?= $e($guide['question']) ?></h2>
            <p><?= $e($guide['advice']) ?></p>
        </div>
        <div>
            <h3 class="font-display"><?= $en?'What to bring':'Cosa portare' ?></h3>
            <p><?= $e($guide['bring']) ?></p>
            <a class="phone-link" href="<?= $e($brand['url']) ?>" target="_blank" rel="noopener noreferrer"><?= $en?'Official website':'Sito ufficiale' ?> <?= $e($brand['name']) ?> ↗</a>
        </div>
    </section>
    <?php else: ?>
    <section id="operatori">
        <h2 class="font-display"><?= $operatorsHeading ?></h2>
        <nav class="phone-brands" aria-label="<?= $en?'Mobile and home providers':'Operatori di telefonia e servizi casa' ?>">
            <?php foreach ($operators as $code=>$op): ?>
            <a href="<?= $e(Campaigns::carry(Operators::path($locale,$code))) ?>">
                <span class="font-display"><?= $e($op['name']) ?></span>
                <small><?= $e(Guides::for($code,$locale)['services']) ?></small>
            </a>
            <?php endforeach ?>
        </nav>
    </section>
    <?php endif ?>
    <section id="offerte">
        <p class="section-label"><?= $en?'At our store':'In negozio' ?></p>
        <h2 class="font-display"><?= $en?'Plans and instalments':'Offerte e rate' ?><?= $brand?' '.$e($brand['name']):'' ?></h2>
        <?php if ($offers): ?>
        <div class="phone-offers">
            <?php foreach ($offers as $index=>$offer): ?>
                <?php if ($index===6): ?>
                    </div>
                    <details class="phone-more">
                        <summary><?= $en?'More plans and instalments':'Altre offerte e rate' ?> (<?= count($offers)-6 ?>)</summary>
                        <div class="phone-offers">
                <?php endif ?>
                <article>
                    <p class="section-label"><?= $e($operators[$offer['operator']]['name']) ?> · <?= $offer['kind']==='installment'?($en?'Instalments':'Rate'):($en?'Plan':'Offerta') ?></p>
                    <h3 class="font-display"><?= $e($offer['title']) ?></h3>
                    <p><?= $e($offer['description']) ?></p>
                    <p><strong><?= $money($offer['monthly_cents']) ?></strong> × <?= $offer['months'] ?> <?= $en?'months':'mesi' ?> + <?= $money($offer['upfront_cents']) ?> <?= $en?'upfront':'iniziali' ?></p>
                    <p class="phone-total"><?= $en?'Total over this period':'Totale nel periodo' ?> <strong><?= $money($offer['total_cents']) ?></strong></p>
                    <p><?= nl2br($e($offer['requirements'])) ?></p>
                    <?php $inStore=($offer['source_kind']??'website')==='in_store'; ?>
                    <p class="phone-expiry"><?= $day($offer['valid_from']) ?> – <?= $day($offer['valid_until']) ?>
                        <?php if ($inStore): ?> · <?= $en?'Terms verified in store':'Condizioni verificate in negozio' ?><?php endif ?>
                        · <a class="phone-link" href="<?= $e($offer['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= $inStore?($en?'Provider website':'Sito ufficiale del gestore'):($en?'Terms':'Condizioni') ?> ↗</a>
                    </p>
                    <a class="btn-outline" href="<?= $e(Advisor::link($locale,$offer['kind']==='installment'?'telefono':'sim',$offer['operator']).'&piano='.rawurlencode($offer['reference'])) ?>"><?= $en?'Check eligibility':'Verifica se puoi attivarla' ?></a>
                    <?php if ($offer['kind']==='offer' && $offer['monthly_cents']>0): ?>
                        <button type="button" class="phone-link" data-use-plan hidden
                            data-term="<?= $offer['months'] ?>" data-fee="<?= $offer['monthly_cents'] ?>"
                            data-cost="<?= $offer['upfront_cents'] ?>"><?= $en?'Compare with my plan':'Confronta con la mia tariffa' ?></button>
                    <?php endif ?>
                </article>
            <?php endforeach ?>
        </div>
        <?php if (count($offers)>6): ?></details><?php endif ?>
        <?php else: ?>
            <p><?= $en?'Moving your number? Tell us your current provider so we can check which offers you can get in store.':'Vuoi cambiare tariffa? Dicci da quale operatore arrivi e verifichiamo le offerte attivabili in negozio.' ?></p>
            <a class="phone-link" href="<?= $e(Advisor::link($locale,'sim',$slug)) ?>"><?= $en?'Check my options':'Chiedi una verifica' ?> →</a>
        <?php endif ?>
        <?php View::renderPartial('public/partials/telephony-costs',['en'=>$en]) ?>
    </section>
    <?php if (!$brand): ?>
        <?php View::renderPartial('public/partials/telephony-devices',['devices'=>$devices,'isEnglish'=>$en]); ?>
    <?php else: ?>
        <nav class="phone-trail" aria-label="<?= $en?'Other providers':'Altri operatori' ?>">
            <?php foreach ($operators as $code=>$op): if ($code===$slug) continue; ?>
            <a href="<?= $e(Campaigns::carry(Operators::path($locale,$code))) ?>"><?= $e($op['name']) ?></a>
            <?php endforeach ?>
        </nav>
    <?php endif ?>
    <section class="phone-visit">
        <div>
            <h2 class="font-display"><?= $en?'Let’s look at it together':'Ne parliamo al banco?' ?></h2>
            <a class="phone-link" href="<?= I18n::localizedUrl('/dove',$locale) ?>">Piazza Costituzione 68 · Piombino →</a>
        </div>
        <div class="phone-actions">
            <a class="btn-outline" href="tel:+39056531136"><?= $en?'Call':'Chiama' ?> 0565 31136</a>
            <a class="btn-primary" href="#consiglio"><?= $en?'Choose services':'Scegli i servizi' ?> ↑</a>
        </div>
    </section>
</div>
