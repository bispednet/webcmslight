<?php
/** @var array $groups */
/** @var string|null $notice */
/** @var string|null $error */
/** @var string $csrfToken */
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">Menu di navigazione</h1>
        <p class="text-sm text-muted mt-1">Gestisci i collegamenti in alto e in fondo alle pagine. Salva ogni gruppo o voce separatamente. I numeri più bassi vengono mostrati per primi.</p>
    </div>

    <?php if ($notice): ?>
        <div class="card text-sm" role="status"><?= $e($notice) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="card text-sm" role="alert"><?= $e($error) ?></div>
    <?php endif; ?>

    <?php if (empty($groups)): ?>
        <p class="card">Nessun menu configurato.</p>
    <?php endif; ?>
    <?php foreach ($groups as $entry):
        $group = $entry['group'];
        // Translate legacy headings without changing the saved, editable site titles.
        $heading = match ($group['title']) {
            'Header primary' => 'Menu principale',
            'Header more' => 'Altri collegamenti',
            'Header CTA' => 'Pulsanti della testata',
            'Legal' => 'Note legali',
            default => $group['title'],
        };
        $location = match ($group['menu_key']) {
            'header' => 'Testata',
            'footer' => 'Fondo pagina',
            default => $group['menu_key'],
        };
    ?>
        <section class="card space-y-4" style="overflow-wrap:anywhere">
            <div>
                <p class="text-xs text-muted"><?= $e($location) ?> · <code><?= $e($group['group_key']) ?></code></p>
                <h2 class="text-lg font-semibold"><?= $e($heading) ?></h2>
            </div>
            <form method="post" action="/admin/navigation/group/<?= urlencode((string)$group['id']) ?>" aria-label="Gruppo <?= $e($heading) ?>" class="flex flex-wrap gap-3 items-end text-sm">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <label style="flex:1 1 16rem;min-width:0">Titolo del gruppo
                    <input type="text" name="title" value="<?= $e($group['title']) ?>" class="form-input" required>
                </label>
                <label style="width:6rem">Ordine
                    <input type="number" name="sort_order" value="<?= $e($group['sort_order']) ?>" min="0" class="form-input" required>
                </label>
                <label class="flex items-center gap-2" style="min-height:42px">
                    <input type="checkbox" name="is_active" value="1" <?= !empty($group['is_active']) ? 'checked' : '' ?>> Visibile
                </label>
                <button type="submit" class="btn-primary" aria-label="Salva gruppo <?= $e($heading) ?>">Salva gruppo</button>
            </form>

            <?php if (empty($entry['items'])): ?>
                <p class="text-sm text-muted">Nessun collegamento in questo gruppo.</p>
            <?php endif; ?>
            <?php foreach ($entry['items'] as $item): ?>
                <form method="post" action="/admin/navigation/item/<?= urlencode((string)$item['id']) ?>" aria-label="Voce <?= $e($item['label']) ?>" class="flex flex-wrap gap-3 items-end text-sm" style="padding-top:1rem;border-top:1px solid var(--cms-line)">
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <label style="flex:1 1 10rem;min-width:0">Testo del link
                        <input type="text" name="label" value="<?= $e($item['label']) ?>" class="form-input" required>
                    </label>
                    <label style="flex:2 1 14rem;min-width:0">Destinazione
                        <input type="text" name="url" value="<?= $e($item['url']) ?>" class="form-input" spellcheck="false" required>
                    </label>
                    <?php if (($group['group_key'] ?? '') === 'footer_social'): ?>
                        <label style="flex:1 1 7rem;min-width:0">Icona
                            <input type="text" name="icon_key" value="<?= $e($item['icon_key'] ?? '') ?>" placeholder="es. twitter" class="form-input">
                        </label>
                    <?php else: ?>
                        <input type="hidden" name="icon_key" value="<?= $e($item['icon_key'] ?? '') ?>">
                    <?php endif; ?>
                    <label style="width:6rem">Ordine
                        <input type="number" name="sort_order" value="<?= $e($item['sort_order']) ?>" min="0" class="form-input" required>
                    </label>
                    <label class="flex items-center gap-2" style="min-height:42px">
                        <input type="checkbox" name="is_external" value="1" <?= !empty($item['is_external']) ? 'checked' : '' ?>> Esterno
                    </label>
                    <label class="flex items-center gap-2" style="min-height:42px">
                        <input type="checkbox" name="is_active" value="1" <?= !empty($item['is_active']) ? 'checked' : '' ?>> Visibile
                    </label>
                    <button type="submit" class="btn-outline" aria-label="Salva voce <?= $e($item['label']) ?>">Salva voce</button>
                </form>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</section>
