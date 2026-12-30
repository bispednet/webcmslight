<?php
use App\Services\Cms\EditorialCover;

/** @var array $posts */
/** @var string|null $notice */
/** @var string|null $error */
/** @var string $csrfToken */
$covers = new EditorialCover(BASE_PATH . '/public');
$canEdit = \App\Services\Auth\CmsAccess::isAdmin();
?>

<section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-acc">Articoli</h1>
        <?php if ($canEdit): ?>
        <a href="/admin/posts/create" class="inline-flex items-center px-4 py-2 rounded-md bg-pri text-white text-sm font-medium hover:bg-red-500/80 transition">
            Nuovo articolo
        </a>
        <?php endif; ?>
    </div>

    <?php if ($notice): ?>
        <div class="card border-emerald-500/40 bg-emerald-500/10 text-emerald-100 text-sm">
            <?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="card border-red-500/40 bg-red-500/10 text-red-100 text-sm">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (isset($paging)) \App\Core\View::renderPartial('admin/partials/paging', $paging); ?>
    <?php if (empty($posts)): ?>
        <div class="card text-sm text-muted">
            <p>Prova a cambiare la ricerca o il filtro.</p>
        </div>
    <?php else: ?>
        <div class="card overflow-x-auto">
            <table class="w-full text-sm cms-results">
                <thead class="text-xs uppercase text-muted tracking-wide">
                    <tr>
                        <th class="text-left py-2">Titolo</th>
                        <th class="text-left py-2">URL breve</th>
                        <th class="text-left py-2 hidden md:table-cell">Data</th>
                        <th class="text-left py-2 hidden md:table-cell">Stato</th>
                        <th class="text-right py-2">Azioni</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td class="py-3 font-medium text-acc">
                                <?php $cover = (string)($post['image_url'] ?? ''); ?>
                                <?php if ($covers->available($cover)): ?>
                                    <img src="<?= htmlspecialchars($cover, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy"
                                         width="96" height="54" class="rounded-md mb-2" style="width:96px;height:54px;object-fit:contain;background:#fff">
                                <?php elseif (!empty($post['auto_generated'])): ?>
                                    <p class="text-sm text-red-400">Verifica copertina</p>
                                <?php endif; ?>
                                <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3 text-muted">
                                <?= htmlspecialchars($post['slug'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <?= htmlspecialchars($post['published_at'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3 hidden md:table-cell">
                                <?php if ((int)$post['is_published'] === 1): ?>
                                    <span class="inline-flex items-center gap-2 text-emerald-300">
                                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span> Pubblicato
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-2 text-muted">
                                        <span class="h-2 w-2 rounded-full bg-yellow-400"></span> Bozza
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3">
                                <div class="flex flex-wrap items-center justify-end gap-3">
                                    <?php if (!empty($post['is_published'])): ?>
                                        <a class="text-cy hover:underline" href="/admin/marketing?post=<?= (int)$post['id'] ?>">Crea post social</a>
                                    <?php endif; ?>
                                    <?php if ($canEdit): ?>
                                    <a href="/admin/posts/edit/<?= urlencode((string)$post['id']) ?>" class="text-cy hover:underline">Modifica</a>
                                    <form method="post" action="/admin/posts/delete/<?= urlencode((string)$post['id']) ?>" onsubmit="return confirm('Eliminare definitivamente questo articolo?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="text-red-400 hover:text-red-300 text-sm">Elimina</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if (isset($paging)) \App\Core\View::renderPartial('admin/partials/paging', $paging+['bottom'=>true]); ?>
</section>
