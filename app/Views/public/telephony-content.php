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
$context=compact('locale','operators','slug');
$visit=I18n::localizedUrl('/appuntamenti',$locale).'?'.http_build_query(['service'=>'MB']+Advisor::campaign());
?>
<div class="mobile-shop">
    <?php if ($brand): ?>
        <nav class="phone-trail" aria-label="<?= $en?'You are here':'Percorso' ?>">
            <a href="<?= $e(Campaigns::carry($hub)) ?>">← <?= $en?'All providers':'Tutti gli operatori' ?></a>
        </nav>
    <?php endif ?>
    <section class="phone-start tech-grid" id="<?= $brand?'consiglio':'operatori' ?>">
        <div class="phone-intro">
            <?php if ($brand): ?>
                <div class="phone-mark" aria-hidden="true"><?php View::renderPartial('public/partials/provider-mark',['slug'=>$slug,'name'=>$brand['name']]) ?></div>
                <h1 class="font-display"><?= $e($brand['name']) ?><br> <span><?= $en?'in Piombino':'a Piombino' ?></span></h1>
                <p><?= $e($guide['services']) ?></p>
            <?php else: ?>
                <p class="section-label"><?= $en?'Multi-brand store':'Negozio multibrand' ?></p>
                <h1 class="font-display"><?= $en?'Mobile plans':'Telefonia' ?><br> <span><?= $en?'in Piombino':'a Piombino' ?></span></h1>
                <p><?= $en?'Switch networks, keep your number or pick a new phone. We’ll help you set it up in store.':'Vuoi cambiare gestore o smartphone? Ti aiutiamo a tenere il numero e a configurare il nuovo telefono.' ?></p>
                <div class="phone-actions">
                    <a class="btn-primary" href="<?= $e($visit) ?>"><?= $en?'Book a visit':'Prenota in negozio' ?></a>
                    <a class="btn-outline" href="#consiglio"><?= $en?'Ask for advice':'Chiedi consiglio' ?></a>
                </div>
            <?php endif ?>
            <nav class="phone-trail" aria-label="<?= $en?'On this page':'In questa pagina' ?>">
                <a href="#offerte"><?= $en?'Plans and instalments':'Offerte e rate' ?> ↓</a>
                <a href="<?= $brand?$e(Campaigns::carry($hub.'#dispositivi')):'#dispositivi' ?>"><?= $en?'Phones and accessories':'Smartphone e accessori' ?> <?= $brand?'→':'↓' ?></a>
            </nav>
        </div>
        <?php if ($brand): ?>
            <?php View::renderPartial('public/partials/telephony-advisor',$context) ?>
        <?php else: ?>
            <nav class="phone-brands" aria-label="<?= $en?'Mobile and home providers':'Operatori di telefonia e servizi casa' ?>">
                <?php foreach ($operators as $code=>$op): ?>
                    <a href="<?= $e(Campaigns::carry(Operators::path($locale,$code))) ?>">
                        <span aria-hidden="true"><?php View::renderPartial('public/partials/provider-mark',['slug'=>$code,'name'=>$op['name']]) ?></span>
                        <span class="phone-brand-title"><?= $e($op['name']) ?> <span aria-hidden="true">→</span></span>
                    </a>
                <?php endforeach ?>
            </nav>
        <?php endif ?>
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

        </div>
    </section>
    <?php endif ?>
    <?php if (!$brand): ?><div class="phone-consult<?= $offers?' phone-consult--plans':'' ?>" id="consiglio"><?php endif ?>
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
                    <p class="phone-expiry"><?= $en?'In store':'In negozio' ?> · <?= $day($offer['valid_from']) ?> – <?= $day($offer['valid_until']) ?></p>
                    <a class="btn-outline" href="<?= $e(Advisor::link($locale,$offer['kind']==='installment'?'telefono':'sim',$offer['operator']).'&piano='.rawurlencode($offer['reference'])) ?>"><?= $en?'Check eligibility':'Verifica se puoi attivarla' ?></a>
                </article>
            <?php endforeach ?>
        </div>
        <?php if (count($offers)>6): ?></details><?php endif ?>
        <?php else: ?>
            <p><?= $en?'Bring your current plan or remaining phone payments. We’ll check which offers you can activate in store.':'Porta la tariffa attuale o il riepilogo delle rate. Verifichiamo insieme quali offerte puoi attivare in negozio.' ?></p>
            <?php if ($brand): ?>
                <a class="phone-link" href="<?= $e(Advisor::link($locale,'sim',$slug)) ?>"><?= $en?'Ask the shop':'Chiedi una verifica' ?> →</a>
            <?php endif ?>
        <?php endif ?>
    </section>
    <?php if (!$brand): ?>
        <?php View::renderPartial('public/partials/telephony-advisor',$context) ?>
    </div>
    <?php endif ?>
    <?php if (!$brand): ?>
        <?php View::renderPartial('public/partials/telephony-devices',['devices'=>$devices,'isEnglish'=>$en]); ?>
    <?php else: ?>
        <nav class="phone-others" aria-label="<?= $en?'Other providers':'Altri operatori' ?>">
            <?php foreach ($operators as $code=>$op): if ($code===$slug) continue; ?>
            <a href="<?= $e(Campaigns::carry(Operators::path($locale,$code))) ?>"><?php View::renderPartial('public/partials/provider-mark',['slug'=>$code,'name'=>$op['name']]) ?></a>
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
