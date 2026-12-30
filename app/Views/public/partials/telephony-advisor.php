<?php
use App\Services\Telephony\Advisor;
use App\Support\I18n;

$e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$en=$locale==='en';
$needs=Advisor::labels($locale);
$advicePath=I18n::localizedUrl('/contatti',$locale);
$cta=$en?'Book a visit':'Prenota in negozio';
?>
<form class="phone-advisor" action="<?= $advicePath ?>" method="get" aria-label="<?= $en?'Speak to our team':'Chiedi al banco' ?>">
    <?php foreach (Advisor::campaign() as $key=>$v): ?>
        <input type="hidden" name="<?= $e($key) ?>" value="<?= $e($v) ?>">
    <?php endforeach ?>
    <fieldset>
        <legend class="font-display"><?= $en?'What do you need?':'Come possiamo aiutarti?' ?></legend>
        <div class="phone-picks">
            <?php foreach ($needs as $key=>$value): ?>
            <label>
                <input type="checkbox" name="mobile[]" value="<?= $key ?>">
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
