<?php require __DIR__ . '/labels.php'; ?>
<section class="space-y-6">
    <div>
        <p class="text-sm uppercase tracking-[.2em] text-cy">Assistente del sito</p>
        <h1 class="text-2xl font-semibold">Conversazioni AI</h1>
    </div>

    <div class="grid gap-4 md:grid-cols-4">
        <?php foreach (['total' => 'Conversazioni', 'qualified' => 'Qualificate', 'handed_off' => 'Link WhatsApp preparati', 'average_score' => 'Punteggio medio'] as $key => $label): ?>
            <div class="card">
                <p class="text-sm text-muted"><?= htmlspecialchars($label) ?></p>
                <p class="mt-2 text-3xl font-semibold"><?= (int)($stats[$key] ?? 0) ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 class="font-semibold">Ultime conversazioni</h2>
    <?php if (empty($conversations)): ?>
        <p class="card text-sm">Nessuna conversazione registrata.</p>
    <?php else: ?>
    <div class="card overflow-x-auto" role="region" aria-label="Ultime conversazioni" tabindex="0">
        <table class="w-full text-sm" style="min-width:55rem">
            <thead class="text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th scope="col" class="py-2">Data</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Settore</th>
                    <th scope="col">Agente</th>
                    <th scope="col">Interesse</th>
                    <th scope="col">Urgenza</th>
                    <th scope="col">Stato</th>
                    <th scope="col">Punteggio</th>
                    <th scope="col">Azione</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border/60">
            <?php foreach ($conversations as $item):
                $itemData = json_decode((string)($item['structured_data'] ?? '{}'), true) ?: [];
                $analytics = $itemData['analytics'] ?? null;
                $temp = $analytics['lead_temperature'] ?? null;
                $agentKey = $itemData['active_agent'] ?? ($item['assigned_to'] ?? 'router');
                $tempClass = match ($temp) { 'hot' => 'text-red-500 font-bold', 'warm' => 'text-amber-400', default => 'text-muted' };
            ?>
                <tr>
                    <td class="py-3 text-muted"><?= htmlspecialchars((string)$item['created_at']) ?></td>
                    <td>
                        <?= htmlspecialchars((string)($item['customer_name'] ?: 'Anonimo')) ?>
                        <?php if (!empty($item['customer_phone'])): ?>
                            <span class="ml-1 text-xs text-muted"><?= htmlspecialchars((string)$item['customer_phone']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= $aiLabel($item['main_sector']) ?></td>
                    <td><?= $aiLabel($agentKey) ?></td>
                    <td class="<?= $tempClass ?>"><?= $aiLabel($temp) ?></td>
                    <td><?= $aiLabel($item['urgency']) ?></td>
                    <td><?= $aiLabel($item['status']) ?></td>
                    <td><?= (int)$item['lead_score'] ?></td>
                    <td><a aria-label="Apri conversazione n. <?= (int)$item['id'] ?>" class="text-cy hover:underline" href="/admin/ai-concierge/conversations/<?= (int)$item['id'] ?>">Apri</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
