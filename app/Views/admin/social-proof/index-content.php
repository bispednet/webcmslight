<?php
/** @var array $items */
/** @var string|null $notice */
/** @var string|null $error */
/** @var string $csrfToken */
?>

<section class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold text-acc">Testimonianze</h1>
        <a href="/admin/social-proof/create" class="inline-flex items-center px-4 py-2 rounded-md bg-pri text-white text-sm font-medium hover:bg-red-500/80 transition">
            Nuova testimonianza
        </a>
    </div>

    <?php if ($notice): ?>
        <div role="status" class="card border-emerald-500/40 bg-emerald-500/10 text-emerald-100 text-sm">
            <?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div role="alert" class="card border-red-500/40 bg-red-500/10 text-red-100 text-sm">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <div class="card text-sm text-muted">
            <p>Nessuna testimonianza. <a href="/admin/social-proof/create" class="text-acc underline">Aggiungi la prima</a>.</p>
        </div>
    <?php else: ?>
        <div class="card overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs uppercase text-muted tracking-wide">
                    <tr>
                        <th scope="col" class="text-left py-2">Autore</th>
                        <th scope="col" class="text-left py-2 hidden md:table-cell">Nome utente</th>
                        <th scope="col" class="text-left py-2">Tipo</th>
                        <th scope="col" class="text-left py-2 hidden md:table-cell">Posizione</th>
                        <th scope="col" class="text-right py-2">Azioni</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="py-3 font-medium text-acc">
                                <?= htmlspecialchars($item['author_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <?= htmlspecialchars($item['author_handle'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3 text-muted">
                                <?= htmlspecialchars(['Tweet' => 'Post su X', 'Testimonial' => 'Testimonianza', 'Media' => 'Stampa'][$item['content_type']] ?? $item['content_type'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <?= htmlspecialchars((string)($item['sort_order'] ?? 0), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="/admin/social-proof/edit/<?= urlencode((string)$item['id']) ?>" class="text-cy hover:underline">Modifica</a>
                                    <form method="post" action="/admin/social-proof/delete/<?= urlencode((string)$item['id']) ?>" onsubmit="return confirm('Eliminare questa testimonianza?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="text-red-400 hover:text-red-300 text-sm">Elimina</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
