<?php
/** @var array $offers */
/** @var list<string> $codes */
foreach ($codes as $index => $code):
    $offer = $offers[$code];
?>
    <div class="review-card" data-animate data-animate-delay="<?= $index * 80 ?>">
        <div class="review-card__stars">
            <h3 class="font-display font-black text-base" style="color:var(--c-acc)"><?= htmlspecialchars($offer['title'], ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <p class="review-card__text" style="font-style:normal"><?= htmlspecialchars($offer['text'], ENT_QUOTES, 'UTF-8') ?></p>
        <div class="review-card__author"><?= htmlspecialchars($offer['label'], ENT_QUOTES, 'UTF-8') ?></div>
        <div class="review-card__source">
            <a class="inline-flex py-2 text-sm font-bold underline" style="color:var(--c-link)" href="<?= htmlspecialchars($offer['href'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($offer['cta'], ENT_QUOTES, 'UTF-8') ?> →</a>
        </div>
    </div>
<?php endforeach; ?>
