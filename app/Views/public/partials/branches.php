<?php
use App\Services\Marketing\Profiles;
$escape=static fn(string $s)=>htmlspecialchars($s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<section class="info-card">
    <h2 class="font-display text-xl font-black mb-3" style="color:var(--c-acc)"><?= $isEnglish?'Our locations in Piombino':'I nostri punti a Piombino' ?></h2>
    <ul class="text-sm">
    <?php foreach ($locations as $suffix=>$place): ?>
        <li class="flex flex-wrap items-center justify-between gap-3 py-3 border-b" style="border-color:var(--c-border)">
            <div>
                <strong class="block"><?= $escape($place['name']) ?></strong>
                <span style="color:var(--c-muted)"><?= $escape($place['address']) ?></span>
            </div>
            <div class="flex flex-wrap gap-4 font-bold" style="color:var(--c-link)">
                <?php foreach (['maps'=>$isEnglish?'Map':'Mappa', 'review'=>$isEnglish?'Write a review':'Recensisci'] as $key=>$label): ?>
                    <?php if ($place[$key] && ($key!=='review' || $suffix!=='')): ?>
                        <a class="py-2 underline" href="<?= $escape($place[$key]) ?>" aria-label="<?= $escape($label.' · '.$place['name']) ?>" target="_blank" rel="noopener noreferrer"><?= $label ?></a>
                    <?php endif ?>
                <?php endforeach ?>
            </div>
        </li>
    <?php endforeach ?>
    </ul>
    <?php if (!empty($otherProfiles)): ?>
        <details class="mt-4 text-sm">
            <summary class="cursor-pointer font-bold py-2"><?= $isEnglish?'More social profiles':'Altri profili social' ?></summary>
            <ul class="grid gap-3 mt-3 sm:grid-cols-2" style="color:var(--c-link)">
            <?php foreach ($otherProfiles as $key=>$url): ?>
                <li><a href="<?= $escape($url) ?>" class="underline" target="_blank" rel="noopener noreferrer"><?= str_starts_with($key,'facebook_')?'Facebook · ':'' ?><?= $escape($isEnglish && $key==='facebook_secondary'?'SaraBisped · secondary':Profiles::LABELS[$key]) ?></a></li>
            <?php endforeach ?>
            </ul>
        </details>
    <?php endif ?>
</section>
