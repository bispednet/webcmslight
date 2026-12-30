<?php
/** @var array $assets */
/** @var string|null $notice */
/** @var string|null $error */
/** @var string $csrfToken */
?>

<section class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-acc">Materiali stampa</h1>
            <p class="text-xs text-muted mt-1">File scaricabili dalla pagina Stampa.</p>
        </div>
        <a href="/admin/press/create" class="inline-flex items-center px-4 py-2 rounded-md bg-pri text-white text-sm font-medium hover:bg-red-500/80 transition">
            Nuovo materiale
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

    <?php if (empty($assets)): ?>
        <div class="card text-sm text-muted">
            <p>Nessun materiale. <a href="/admin/press/create" class="text-acc underline">Aggiungi il primo file</a>.</p>
        </div>
    <?php else: ?>
        <div class="card overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs uppercase text-muted tracking-wide">
                    <tr>
                        <th scope="col" class="text-left py-2">Tipo</th>
                        <th scope="col" class="text-left py-2">Etichetta</th>
                        <th scope="col" class="text-left py-2 hidden md:table-cell">File</th>
                        <th scope="col" class="text-left py-2 hidden md:table-cell">Posizione</th>
                        <th scope="col" class="text-right py-2">Azioni</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    <?php foreach ($assets as $asset): ?>
                        <tr>
                            <td class="py-3 text-muted">
                                <?= htmlspecialchars(['Logo' => 'Logo', 'Brand Guide' => 'Guida al marchio', 'One-Pager' => 'Scheda sintetica'][$asset['asset_type']] ?? $asset['asset_type'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="py-3 font-medium text-acc">
                                <?= htmlspecialchars($asset['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <a href="<?= htmlspecialchars($asset['file_path'], ENT_QUOTES, 'UTF-8'); ?>" class="text-cy hover:underline" target="_blank" rel="noopener">
                                    <?= htmlspecialchars($asset['file_path'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <?= htmlspecialchars((string)($asset['sort_order'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="py-3">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="/admin/press/edit/<?= urlencode((string)$asset['id']); ?>" class="text-cy hover:underline">Modifica</a>
                                    <form method="post" action="/admin/press/delete/<?= urlencode((string)$asset['id']); ?>" onsubmit="return confirm('Eliminare questo materiale?');">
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
