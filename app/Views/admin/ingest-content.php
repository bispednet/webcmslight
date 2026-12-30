<?php
/** @var array $log */
/** @var array $sources */
use App\Services\Security\Csrf;
$csrf = Csrf::token();
$category = static fn(string $source): string => match ($source) {
    'all' => 'Tutte le categorie',
    'smartphone' => 'Smartphone',
    'informatica' => 'Informatica',
    'gaming' => 'Gaming',
    'connettivita' => 'Connettività',
    'energia' => 'Energia',
    default => $source,
};
$actions = ['error' => 'Errore', 'blog_post_created' => 'Bozza creata'];
?>
<div class="space-y-8" style="overflow-wrap:anywhere">
    <div>
        <h1 class="text-2xl font-black font-display">Redazione blog</h1>
        <p class="mt-1 text-sm" style="color:var(--cms-muted)">Le fonti alimentano solo bozze. Verifica condizioni, scadenze e traduzione prima della pubblicazione.</p>
    </div>

    <?php foreach (['ingest_ok' => 'success', 'ingest_error' => 'danger'] as $key => $type): ?>
        <?php $msg = \App\Support\Flash::pull($key); if ($msg): ?>
            <div role="<?= $type === 'danger' ? 'alert' : 'status' ?>" class="info-card <?= $type === 'success' ? 'info-card--accent' : '' ?>" style="<?= $type === 'danger' ? 'border-color:var(--cms-danger)' : '' ?>">
                <p class="text-sm"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- Trigger form -->
    <div class="info-card">
        <h2 class="font-bold mb-3">Prepara bozze</h2>
        <form method="post" action="/admin/ingest/run" class="flex flex-wrap gap-3 items-end">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div>
                <label class="form-label text-xs" for="ingest-category">Categoria</label>
                <select id="ingest-category" name="category" class="form-select">
                    <option value="all">Tutte</option>
                    <option value="smartphone">Smartphone</option>
                    <option value="informatica">Informatica</option>
                    <option value="gaming">Gaming</option>
                    <option value="connettivita">Connettività</option>
                    <option value="energia">Energia</option>
                </select>
            </div>
            <button type="submit" class="btn-primary">Metti in coda</button>
        </form>
        <p class="mt-3 text-xs" style="color:var(--cms-muted)">Puoi lasciare la pagina mentre il sistema elabora le fonti. Torna qui per controllare i risultati.</p>
    </div>

    <section class="info-card">
        <h2 class="font-bold mb-3">Ultime esecuzioni · UTC</h2>
        <?php $states=['queued'=>'In coda','running'=>'In corso','drafts'=>'Bozze pronte','empty'=>'Nessuna novità','partial'=>'Esito parziale','error'=>'Errore'];
        if (empty($runs)): ?>
            <p class="text-sm text-muted">Nessuna elaborazione avviata.</p>
        <?php endif; ?>
        <?php foreach ($runs as $run): ?>
        <p class="py-2 text-sm"><?= htmlspecialchars($run['created_at'].' · '.$category($run['source']).' · '.($states[$run['state']] ?? $run['state'])) ?>
        · Bozze <?= (int)$run['drafts'] ?> · Errori <?= (int)$run['errors'] ?></p>
        <?php endforeach; ?>
    </section>
    <!-- Sources table -->
    <div class="info-card">
        <h2 class="font-bold mb-3">Fonti configurate</h2>
        <div class="overflow-x-auto" role="region" aria-label="Fonti configurate" tabindex="0">
            <table class="w-full text-xs" style="border-collapse:collapse">
                <thead>
                    <tr style="border-bottom:1px solid var(--cms-line)">
                        <th scope="col" class="text-left py-1 pr-4" style="color:var(--cms-muted)">Marchio</th>
                        <th scope="col" class="text-left py-1 pr-4" style="color:var(--cms-muted)">Categoria</th>
                        <th scope="col" class="text-left py-1 pr-4" style="color:var(--cms-muted)">Tipo</th>
                        <th scope="col" class="text-left py-1 pr-4" style="color:var(--cms-muted)">URL</th>
                        <th scope="col" class="text-left py-1" style="color:var(--cms-muted)">Stato</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sources as $s): ?>
                    <tr style="border-bottom:1px solid rgba(255,255,255,.06)">
                        <td class="py-1 pr-4 font-bold" style="color:var(--cms-ink)"><?= htmlspecialchars($s['brand'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="py-1 pr-4" style="color:var(--cms-muted)"><?= htmlspecialchars($category($s['_category']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="py-1 pr-4" style="color:var(--cms-muted)"><?= htmlspecialchars(strtoupper($s['type']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="py-1 pr-4 max-w-xs" style="color:var(--cms-brand)">
                            <a href="<?= htmlspecialchars($s['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($s['url'], ENT_QUOTES, 'UTF-8') ?></a>
                        </td>
                        <td class="py-1">
                            <?php if ($s['enabled'] ?? false): ?>
                                <span class="text-green-400">Attiva</span>
                            <?php else: ?>
                                <span style="color:var(--cms-muted)">Disattivata</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs" style="color:var(--cms-muted)">
            Modifica <code>scripts/auto-update/sources.json</code> per aggiungere o disattivare le fonti.
        </p>
    </div>

    <!-- Log -->
    <div class="info-card">
        <h2 class="font-bold mb-3">Attività recenti</h2>
        <?php if (empty($log)): ?>
            <p class="text-sm" style="color:var(--cms-muted)">Le attività compariranno dopo la prima elaborazione.</p>
        <?php else: ?>
            <div class="overflow-x-auto max-h-80 overflow-y-auto" role="region" aria-label="Attività recenti" tabindex="0">
                <table class="w-full text-xs" style="border-collapse:collapse">
                    <thead>
                        <tr style="border-bottom:1px solid var(--cms-line)">
                            <th scope="col" class="text-left py-1 pr-3" style="color:var(--cms-muted)">Data</th>
                            <th scope="col" class="text-left py-1 pr-3" style="color:var(--cms-muted)">Azione</th>
                            <th scope="col" class="text-left py-1 pr-3" style="color:var(--cms-muted)">Percorso</th>
                            <th scope="col" class="text-left py-1" style="color:var(--cms-muted)">Messaggio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($log as $entry): ?>
                        <tr style="border-bottom:1px solid rgba(255,255,255,.04)">
                            <td class="py-1 pr-3" style="color:var(--cms-muted)"><?= substr($entry['created_at'], 0, 16) ?></td>
                            <td class="py-1 pr-3">
                                <span style="color:<?= $entry['action'] === 'error' ? 'var(--cms-danger)' : ($entry['action'] === 'blog_post_created' ? 'var(--cms-good)' : 'var(--cms-ink)') ?>">
                                    <?= htmlspecialchars($actions[$entry['action']] ?? $entry['action'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="py-1 pr-3" style="color:var(--cms-muted)"><?= htmlspecialchars((string)$entry['entity_slug'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="py-1 max-w-sm" style="color:var(--cms-ink)"><?= htmlspecialchars((string)$entry['message'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
