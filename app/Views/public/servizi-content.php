<?php
use App\Core\View;
use App\Services\Commercial\Campaigns;
use App\Services\Telephony\Operators;

/** @var array $settings */
/** @var array $products */

$en = \App\Support\I18n::currentLocale() === 'en';
$services = require __DIR__ . '/partials/service-offers.php';
$mobileHref = htmlspecialchars(Campaigns::carry(Operators::path($en ? 'en' : 'it')), ENT_QUOTES, 'UTF-8');
$energyHref = htmlspecialchars(Campaigns::carry($en ? '/en/energy' : '/energia'), ENT_QUOTES, 'UTF-8');
$icons = [
    'PC' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0H3"/>',
    'WF' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z"/>',
    'EN' => '<path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z"/>',
    'GM' => '<path stroke-linecap="round" stroke-linejoin="round" d="M14.25 6.087c0-.355.186-.676.401-.959.221-.29.349-.634.349-1.003 0-1.036-1.007-1.875-2.25-1.875s-2.25.84-2.25 1.875c0 .369.128.713.349 1.003.215.283.401.604.401.959v0a.64.64 0 0 1-.657.643 48.39 48.39 0 0 1-4.163-.3c.186 1.613.293 3.25.315 4.907a.656.656 0 0 1-.658.663v0c-.355 0-.676-.186-.959-.401a1.647 1.647 0 0 0-1.003-.349c-1.036 0-1.875 1.007-1.875 2.25s.84 2.25 1.875 2.25c.369 0 .713-.128 1.003-.349.283-.215.604-.401.959-.401v0c.31 0 .555.26.532.57a48.039 48.039 0 0 1-.642 5.056c1.518.19 3.058.309 4.616.354a.64.64 0 0 0 .657-.643v0c0-.355-.186-.676-.401-.959a1.647 1.647 0 0 1-.349-1.003c0-1.035 1.008-1.875 2.25-1.875 1.243 0 2.25.84 2.25 1.875 0 .369-.128.713-.349 1.003-.215.283-.401.604-.401.959v0c0 .333.277.599.61.58a48.1 48.1 0 0 0 5.427-.63 48.05 48.05 0 0 0 .582-4.717.532.532 0 0 0-.533-.57v0c-.355 0-.676.186-.959.401-.29.221-.634.349-1.003.349-1.036 0-1.875-1.007-1.875-2.25s.84-2.25 1.875-2.25c.369 0 .713.128 1.003.349.283.215.604.401.959.401v0a.656.656 0 0 0 .658-.663 48.422 48.422 0 0 0-.37-5.36c-1.886.342-3.81.574-5.766.689a.578.578 0 0 1-.61-.58v0Z"/>',
    'IT' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/>',
    'AI' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z"/>',
    'NU' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v3M3 5v14a2 2 0 0 0 2 2h3M5.5 17h2M8 11h10m-3-3 3 3-3 3m-4 0v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2h-2M15 18h2"/>',
    'BB' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 19V5m18 14v-7a3 3 0 0 0-3-3h-6v6M3 15h18M10 10a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0Z"/>',
    'SA' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 4H5v17h14V4h-3M8 2h8v4H8zM8 11l1 1 2-2m2 1h3m-8 5 1 1 2-2m2 1h3"/>',
];
?>

<div class="space-y-12">

    <!-- Hero -->
    <section class="tech-grid rounded-lg border p-6 md:p-16" style="border-color:var(--c-border);background:var(--c-surface)" data-animate>
        <p class="section-label mb-5"><?= $en ? 'Services' : 'Servizi' ?> bisp&amp;d</p>
        <h1 class="max-w-4xl font-display text-4xl font-black tracking-tight md:text-5xl" style="color:var(--c-acc)">
            <?= $en ? 'How can we help?' : 'Come possiamo aiutarti?' ?>
        </h1>
        <nav class="shop-choices shop-choices--services" aria-label="<?= $en ? 'Shop advice' : 'Consulenza in negozio' ?>">
            <a href="<?= $mobileHref ?>">
                <strong><?= $en ? 'Mobile plans' : 'Telefonia' ?></strong>
                <span><?= $en ? 'SIMs and switching networks' : 'SIM e cambio gestore' ?></span>
            </a>
            <a href="<?= htmlspecialchars(Campaigns::carry($en ? '/en/products' : '/products'), ENT_QUOTES, 'UTF-8') ?>">
                <strong><?= $en ? 'PCs &amp; gaming' : 'PC e gaming' ?></strong>
                <span><?= $en ? 'Computer catalog' : 'Catalogo informatica' ?></span>
            </a>
            <a href="<?= $energyHref ?>">
                <strong><?= $en ? 'Electricity &amp; gas' : 'Luce e gas' ?></strong>
                <span><?= $en ? 'Help with your bill' : 'Leggiamo la bolletta' ?></span>
            </a>
        </nav>
    </section>

    <!-- Service cards -->
    <section>
        <p class="section-label mb-5">Cosa facciamo</p>
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            <?php $index = 0; foreach ($services as $code => $service): ?>
                <article id="<?= htmlspecialchars($service['id'], ENT_QUOTES, 'UTF-8'); ?>"
                         class="service-card scroll-mt-28"
                         data-animate data-animate-delay="<?= $index++ * 80 ?>">
                    <div class="mb-3 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded" style="background:rgba(209,25,32,.12)">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="color:var(--bisped-red)">
                                <?= $icons[$code] ?>
                            </svg>
                        </div>
                        <span class="text-xs font-black uppercase tracking-widest" style="color:var(--bisped-red)">
                            <?= htmlspecialchars($service['label'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                    <h2 class="font-display text-lg font-black leading-snug mb-3" style="color:var(--c-acc)">
                        <?= htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8'); ?>
                    </h2>
                    <p class="text-sm leading-6" style="color:var(--c-muted)">
                        <?= htmlspecialchars($service['text'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <div class="mt-4 flex flex-wrap gap-3 text-sm font-bold" style="color:var(--c-link)">
                        <a class="underline" href="<?= htmlspecialchars($service['href'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($service['cta'], ENT_QUOTES, 'UTF-8') ?> →</a>
                        <?php if ($code === 'BB'): ?>
                            <a class="underline" href="/media/bisped/guida-ospitalita.pdf"><?= $en ? 'Hospitality guide (PDF)' : 'Guida per l’ospitalità (PDF)' ?></a>
                        <?php elseif ($code === 'NU'): ?>
                            <a class="underline" href="<?= $mobileHref ?>#dispositivi"><?= $en ? 'Phones and accessories' : 'Smartphone e accessori' ?></a>
                            <a class="underline" href="<?= $mobileHref ?>#consiglio"><?= $en ? 'Mobile advice' : 'Consiglio telefonia' ?></a>
                        <?php elseif ($code === 'EN'): ?>
                            <a class="underline" href="<?= $energyHref ?>"><?= $en ? 'Energy advice' : 'Consulenza energia' ?></a>
                        <?php elseif ($code === 'WF'): ?>
                            <a class="underline" href="<?= htmlspecialchars(Campaigns::carry(Operators::path($en ? 'en' : 'it', 'sky')), ENT_QUOTES, 'UTF-8') ?>"><?= $en ? 'TV and streaming' : 'TV e streaming' ?></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- AI & Software dedicata -->
    <section id="ai-software" class="scroll-mt-28 rounded-lg border p-5 md:p-16 tech-grid" style="border-color:var(--c-border);background:var(--c-surface)" data-animate>
        <div class="flex flex-col gap-4 mb-6 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="section-label mb-4">Intelligenza artificiale</p>
                <h2 class="max-w-3xl font-display text-3xl font-black md:text-4xl" style="color:var(--c-acc)">
                    <?= $en ? 'AI for your business' : 'AI per la tua impresa' ?>
                </h2>
                <div class="mt-5 flex flex-wrap gap-5 font-bold" style="color:var(--c-acc)">
                    <a class="underline" href="/ai"><?= $en ? 'AI consulting' : 'Consulenza AI' ?></a>
                    <a class="underline" href="/ai-locale"><?= $en ? 'Local AI' : 'AI locale' ?></a>
                </div>
            </div>
        </div>

        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">

            <article class="service-card">
                <div class="mb-3 flex items-center gap-3">
                    <div class="flex flex-shrink-0 h-10 w-10 items-center justify-center rounded" style="background:rgba(209,25,32,.12)">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="color:var(--bisped-red)">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5"/>
                        </svg>
                    </div>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color:var(--bisped-red)"><?= $en ? 'Custom software' : 'Software su misura' ?></h3>
                </div>
                <p class="text-sm leading-6" style="color:var(--c-muted)"><?= $en ? 'Connect orders, stock and invoices in one place.' : 'Riunisci ordini, magazzino e fatture.' ?></p>
            </article>

            <article class="service-card">
                <div class="mb-3 flex items-center gap-3">
                    <div class="flex flex-shrink-0 h-10 w-10 items-center justify-center rounded" style="background:rgba(209,25,32,.12)">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="color:var(--bisped-red)">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/>
                        </svg>
                    </div>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color:var(--bisped-red)"><?= $en ? 'Chatbots' : 'Chatbot' ?></h3>
                </div>
                <p class="text-sm leading-6" style="color:var(--c-muted)"><?= $en ? 'Answer common questions and pass the rest to your team.' : 'Rispondi alle domande frequenti e passa le altre al team.' ?></p>
            </article>

            <article class="service-card">
                <div class="mb-3 flex items-center gap-3">
                    <div class="flex flex-shrink-0 h-10 w-10 items-center justify-center rounded" style="background:rgba(209,25,32,.12)">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="color:var(--bisped-red)">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z"/>
                        </svg>
                    </div>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color:var(--bisped-red)"><?= $en ? 'AI agents' : 'Agenti AI' ?></h3>
                </div>
                <p class="text-sm leading-6" style="color:var(--c-muted)"><?= $en ? 'Sort incoming requests and prepare replies for review.' : 'Smista le richieste e prepara bozze da rivedere.' ?></p>
            </article>

            <article class="service-card">
                <div class="mb-3 flex items-center gap-3">
                    <div class="flex flex-shrink-0 h-10 w-10 items-center justify-center rounded" style="background:rgba(209,25,32,.12)">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="color:var(--bisped-red)">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                    </div>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color:var(--bisped-red)"><?= $en ? 'Social media' : 'Social' ?></h3>
                </div>
                <p class="text-sm leading-6" style="color:var(--c-muted)"><?= $en ? 'Create a digital character for your posts and videos.' : 'Crea un personaggio digitale per post e video.' ?></p>
            </article>

            <article class="service-card">
                <div class="mb-3 flex items-center gap-3">
                    <div class="flex flex-shrink-0 h-10 w-10 items-center justify-center rounded" style="background:rgba(209,25,32,.12)">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="color:var(--bisped-red)">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                        </svg>
                    </div>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color:var(--bisped-red)"><?= $en ? '3D avatars' : 'Avatar 3D' ?></h3>
                </div>
                <p class="text-sm leading-6" style="color:var(--c-muted)"><?= $en ? 'Present a product or guide people through a tutorial.' : 'Presenta un prodotto o illustra una procedura.' ?></p>
            </article>

            <article class="service-card">
                <div class="mb-3 flex items-center gap-3">
                    <div class="flex flex-shrink-0 h-10 w-10 items-center justify-center rounded" style="background:rgba(209,25,32,.12)">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5" style="color:var(--bisped-red)">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z"/>
                        </svg>
                    </div>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color:var(--bisped-red)"><?= $en ? 'AI advice' : 'Consulenza AI' ?></h3>
                </div>
                <p class="text-sm leading-6" style="color:var(--c-muted)"><?= $en ? 'Estimate the time and cost of one task.' : 'Valuta tempi e costi di una singola attività.' ?></p>
            </article>

        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="<?= htmlspecialchars($services['AI']['href'], ENT_QUOTES, 'UTF-8') ?>" class="btn-primary"><?= $en ? 'Request a demo' : 'Richiedi una demo' ?></a>
        </div>
    </section>

    <?php if (!empty($products)): ?>
    <!-- Products preview -->
    <section>
        <div class="flex flex-col gap-4 mb-8 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="section-label mb-4"><?= $en ? 'Products' : 'Prodotti' ?></p>
                <h2 class="font-display text-3xl font-black" style="color:var(--c-acc)"><?= $en ? 'Our picks' : 'La nostra selezione' ?></h2>
            </div>
            <a href="/products" class="btn-outline btn-sm flex-shrink-0"><?= $en ? 'Browse products' : 'Vai allo shop' ?> →</a>
        </div>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4" style="overflow-wrap:anywhere">
            <?php View::renderPartial('public/partials/product-grid', ['items' => array_slice(array_values($products), 0, 8)]); ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- CTA -->
    <div class="cta-strip flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between" data-animate>
        <div>
            <h2 class="font-display text-2xl font-black" style="color:var(--c-acc)"><?= $en ? 'Need advice?' : 'Ti serve un consiglio?' ?></h2>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="/contatti" class="btn-primary">Contattaci</a>
            <a href="tel:+39056531136" class="btn-outline">Chiama</a>
        </div>
    </div>

</div>
