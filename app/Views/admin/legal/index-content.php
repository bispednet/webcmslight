<?php
/** @var array $sections */
/** @var string|null $notice */
/** @var string|null $error */
/** @var string $csrfToken */
?>

<section class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-acc">Note legali</h1>
            <p class="text-xs text-muted mt-1">Sezioni per condizioni, privacy e altre informative.</p>
        </div>
        <a href="/admin/legal/create" class="inline-flex items-center px-4 py-2 rounded-md bg-pri text-white text-sm font-medium hover:bg-red-500/80 transition">
            Nuova sezione
        </a>
    </div>

    <?php if ($notice): ?>
        <div role="status" class="card border-emerald-500/40 bg-emerald-500/10 text-emerald-100 text-sm">
            <?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div role="alert" class="card border-red-500/40 bg-red-500/10 text-red-100 text-sm">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($sections)): ?>
        <div class="card text-sm text-muted">
            <p>Nessuna sezione. <a href="/admin/legal/create" class="text-acc underline">Crea la prima sezione</a>.</p>
        </div>
    <?php else: ?>
        <div class="card divide-y divide-border/60">
            <?php foreach ($sections as $section): ?>
                <div class="py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <p class="font-semibold text-acc flex items-center gap-2">
                            <?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?>
                            <span class="text-xs text-muted bg-bg2 border border-stroke rounded px-2 py-1">Posizione <?= htmlspecialchars((string)($section['sort_order'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></span>
                        </p>
                        <p class="text-sm text-muted mt-1 line-clamp-2">
                            <?= htmlspecialchars(strip_tags((string)($section['content_html'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="/admin/legal/edit/<?= urlencode((string)$section['id']); ?>" class="text-cy hover:underline text-sm">Modifica</a>
                        <form method="post" action="/admin/legal/delete/<?= urlencode((string)$section['id']); ?>" onsubmit="return confirm('Eliminare questa sezione?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit" class="text-red-400 hover:text-red-300 text-sm">Elimina</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
