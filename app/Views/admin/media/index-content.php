<?php
/** @var array<int, array{path:string,url:string,size:int,modified:int,type:string,variants:array<string,array{path:string,url:string,size:int,modified:int}>}> $media */
/** @var string|null $notice */
/** @var string|null $error */

$notice = $notice ?? null;
$error = $error ?? null;
$canEdit = \App\Services\Auth\CmsAccess::isAdmin();

$formatSize = static function (int $bytes): string {
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / (1024 * 1024), 2) . ' MB';
};

$pageSize = 36;
$pageCount = max(1, (int)ceil(count($media) / $pageSize));
$page = min($pageCount, max(1, (int)($_GET['page'] ?? 1)));
$pageItems = array_slice($media, ($page - 1) * $pageSize, $pageSize);
?>
<section
    class="space-y-6 max-w-6xl"
    data-media-library
    data-can-edit="<?= $canEdit ? '1' : '0' ?>"
    data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
>
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-acc">Libreria media</h1>
            <p class="text-sm text-muted">Scegli un file e copia il suo indirizzo per riutilizzarlo nelle pagine del sito.</p>
        </div>
    </div>

    <?php if ($canEdit): ?>
    <div class="card space-y-4" data-media-tools>
        <div class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-acc">Gestione immagini</h2>
                <p class="text-sm text-muted">Copia le immagini esterne nella libreria oppure ottimizza i file locali in formato WebP.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <form method="post" action="/admin/media/mirror" data-media-action="mirror">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-pri text-white text-sm font-medium hover:bg-red-500/80 transition disabled:opacity-60">
                        Copia immagini esterne
                    </button>
                </form>
                <form method="post" action="/admin/media/optimize" data-media-action="optimize">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-pri text-white text-sm font-medium hover:bg-red-500/80 transition disabled:opacity-60">
                        Converti in WebP
                    </button>
                </form>
                <form method="post" action="/admin/media/upload" data-media-action="upload" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2" style="max-width:100%">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="text" name="label" aria-label="Etichetta facoltativa" placeholder="Etichetta facoltativa" class="w-full md:w-40 bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none text-xs md:text-sm">
                    <label class="inline-flex items-center gap-2 text-xs md:text-sm text-muted" style="min-width:0;max-width:100%">
                        <input type="file" name="file" aria-label="Immagine da caricare" required style="max-width:100%" accept=".png,.jpg,.jpeg,.webp,.svg,.ico" class="text-xs md:text-sm">
                    </label>
                    <button type="submit" class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-pri text-white text-sm font-medium hover:bg-red-500/80 transition disabled:opacity-60">
                        Carica immagine
                    </button>
                </form>
            </div>
        </div>
        <div class="media-optimize-status hidden" data-media-status>
            <p class="text-xs text-muted" data-media-summary role="status">Pronto.</p>
            <ol class="space-y-1 text-xs" data-media-log></ol>
        </div>
    </div>

    <?php endif; ?>
    <script type="application/json" data-media-index data-page="<?= $page ?>" data-page-size="<?= $pageSize ?>"><?= json_encode($media, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
    <div data-media-toolbar hidden>
        <div class="media-library-search">
            <label for="media-library-query" class="text-sm font-semibold">Cerca per nome o percorso</label>
            <input id="media-library-query" type="search" data-media-query placeholder="Cerca nella libreria" autocomplete="off">
            <span data-media-count class="text-sm text-muted" role="status"></span>
        </div>
        <div class="flex flex-wrap gap-2" data-media-filters role="group" aria-label="Filtra per formato, incluse le varianti"></div>
        <div data-media-pages></div>
    </div>

<?php if (!empty($notice)): ?>
    <div role="status" class="card border-emerald-500/40 bg-emerald-500/10 text-emerald-100 text-sm">
        <?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div role="alert" class="card border-red-500/40 bg-red-500/10 text-red-100 text-sm">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

    <div class="card text-sm text-muted <?= !empty($media) ? 'hidden' : '' ?>" data-media-empty>
        <p>Nessun file in libreria. Qui troverai le immagini caricate dagli editor del sito.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 <?= empty($media) ? 'hidden' : '' ?>" data-media-grid>
        <?php foreach ($pageItems as $item): ?>
                <?php
                $isImage = in_array($item['type'], ['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'ico'], true);
                $url = htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8');
                $path = htmlspecialchars($item['path'], ENT_QUOTES, 'UTF-8');
                $size = $formatSize($item['size']);
                $modified = date('d/m/Y H:i', $item['modified']);
                $typeAttr = htmlspecialchars($item['type'], ENT_QUOTES, 'UTF-8');
                $variants = isset($item['variants']) && is_array($item['variants']) ? $item['variants'] : [];
                $variantTypesAttr = htmlspecialchars(implode(',', array_keys($variants)), ENT_QUOTES, 'UTF-8');
                $width = isset($item['width']) ? (int)$item['width'] : null;
                $height = isset($item['height']) ? (int)$item['height'] : null;
                $dimensions = ($width && $height)
                    ? sprintf('%d × %d px', $width, $height)
                    : 'Dimensioni non disponibili';
                $inUse = !empty($item['in_use']);
                ?>
                <article
                    class="media-card card space-y-3"
                    data-media-card
                    data-media-type="<?= $typeAttr ?>"
                    data-media-variants="<?= $variantTypesAttr ?>"
                    data-media-path="<?= $path ?>"
                    data-media-url="<?= $url ?>"
                    data-media-width="<?= $width !== null ? (string)$width : '' ?>"
                    data-media-height="<?= $height !== null ? (string)$height : '' ?>"
                    data-media-in-use="<?= $inUse ? '1' : '0' ?>"
                >
                    <div class="media-card__thumb bg-bg2 border border-stroke rounded-lg overflow-hidden aspect-video flex items-center justify-center">
                        <?php if ($isImage): ?>
                            <img loading="lazy" decoding="async" src="<?= $url ?>" alt="<?= $path ?>" class="max-h-full max-w-full object-contain media-card__image">
                        <?php else: ?>
                            <span class="text-xs text-muted uppercase tracking-wide"><?= strtoupper($typeAttr) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="space-y-2">
                        <p class="media-card__path text-sm font-semibold text-acc break-all"><?= $path ?></p>
                        <div class="media-card__meta text-xs text-muted space-y-1">
                            <p class="media-card__dimensions"><?= $dimensions ?></p>
                            <p><?= $size ?> &middot; Aggiornato il <?= $modified ?></p>
                        </div>
                        <div class="media-card__status flex items-center gap-2 text-xs">
                            <span class="media-card__badge <?= $inUse ? 'media-card__badge--used' : 'media-card__badge--unused' ?>" data-media-inuse-label>
                                <span class="media-card__badge-dot"></span>
                                <?= $inUse ? 'In uso' : 'Non in uso' ?>
                            </span>
                        </div>
                    </div>
                    <?php if (!empty($variants)): ?>
                        <div class="flex flex-wrap gap-2 text-xs media-card__variants" data-media-variant-list>
                            <?php foreach ($variants as $variantType => $variant): ?>
                                <?php
                                $variantUrl = htmlspecialchars($variant['url'], ENT_QUOTES, 'UTF-8');
                                $variantSize = $formatSize($variant['size']);
                                $variantLabel = strtoupper(htmlspecialchars($variantType, ENT_QUOTES, 'UTF-8'));
                                ?>
                                <div class="media-variant-pill">
                                    <span class="media-variant-label"><?= $variantLabel ?></span>
                                    <span class="media-variant-size"><?= $variantSize ?></span>
                                    <a href="<?= $variantUrl ?>" aria-label="Apri <?= $variantLabel ?> di <?= $path ?>" target="_blank" rel="noopener" class="media-variant-open">Apri</a>
                                    <button type="button" class="media-variant-copy" data-copy-url="<?= $variantUrl ?>" aria-label="Copia URL <?= $variantLabel ?> di <?= $path ?>">Copia</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="media-card__actions flex flex-wrap items-center gap-2 text-sm">
                        <a href="<?= $url ?>" aria-label="Apri <?= $path ?>" target="_blank" rel="noopener" class="media-card__action">Apri</a>
                        <button type="button" class="media-card__action" data-copy-url="<?= $url ?>" aria-label="Copia URL di <?= $path ?>">Copia URL</button>
                        <?php if ($canEdit): ?>
                        <button type="button" class="media-card__action" data-media-replace aria-label="Sostituisci <?= $path ?>">Sostituisci</button>
                        <button type="button" class="media-card__action danger" data-media-delete aria-label="Elimina <?= $path ?>">Elimina</button>
                        <input type="file" accept=".png,.jpg,.jpeg,.webp,.svg,.ico" class="hidden" data-media-replace-input aria-label="Scegli il file sostitutivo">
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
    </div>
    <?php if ($pageCount > 1): ?>
        <noscript>
            <nav aria-label="Pagine della libreria" class="flex flex-wrap gap-3">
                <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Indietro</a><?php endif; ?>
                Pagina <?= $page ?> di <?= $pageCount ?>
                <?php if ($page < $pageCount): ?><a href="?page=<?= $page + 1 ?>">Avanti</a><?php endif; ?>
            </nav>
        </noscript>
    <?php endif; ?>
</section>
