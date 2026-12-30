<?php
/** @var array $studies */
/** @var string|null $notice */
/** @var string|null $error */
/** @var string $csrfToken */
?>

<section class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-acc">Casi di studio</h1>
            <p class="text-xs text-muted mt-1">Progetti presentati nella pagina Clienti.</p>
        </div>
        <a href="/admin/case-studies/create" class="inline-flex items-center px-4 py-2 rounded-md bg-pri text-white text-sm font-medium hover:bg-red-500/80 transition">
            Nuovo caso di studio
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

    <?php if (empty($studies)): ?>
        <div class="card text-sm text-muted">
            <p>Nessun caso di studio. <a href="/admin/case-studies/create" class="text-acc underline">Aggiungi il primo caso</a>.</p>
        </div>
    <?php else: ?>
        <div class="card overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs uppercase text-muted tracking-wide">
                    <tr>
                        <th scope="col" class="text-left py-2">Titolo</th>
                        <th scope="col" class="text-left py-2 hidden md:table-cell">Cliente</th>
                        <th scope="col" class="text-left py-2 hidden md:table-cell">Rete</th>
                        <th scope="col" class="text-left py-2 hidden md:table-cell">Posizione</th>
                        <th scope="col" class="text-right py-2">Azioni</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    <?php foreach ($studies as $study): ?>
                        <tr>
                            <td class="py-3 font-medium text-acc">
                                <?= htmlspecialchars($study['title'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <?= htmlspecialchars($study['client'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <?= htmlspecialchars($study['chain'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <?= htmlspecialchars((string)($study['sort_order'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="py-3">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="/admin/case-studies/edit/<?= urlencode((string)$study['id']); ?>" class="text-cy hover:underline">Modifica</a>
                                    <form method="post" action="/admin/case-studies/delete/<?= urlencode((string)$study['id']); ?>" onsubmit="return confirm('Eliminare questo caso di studio?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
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
