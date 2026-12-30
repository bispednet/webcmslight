<?php require __DIR__ . '/labels.php'; ?>
<section class="space-y-6" style="overflow-wrap:anywhere">
    <a class="text-sm text-cy hover:underline" href="/admin/ai-concierge">&larr; Conversazioni</a>

    <?php
    $data = json_decode((string)($conversation['structured_data'] ?? '{}'), true) ?: [];
    $analytics = $data['analytics'] ?? null;
    $commercialReport = $data['commercial_report'] ?? null;
    $agentKey = $data['active_agent'] ?? 'router';
    $tempLabel = $analytics['lead_temperature'] ?? null;
    $tempClass = match ($tempLabel) { 'hot' => 'text-red-500', 'warm' => 'text-amber-400', default => 'text-muted' };
    ?>

    <div class="card">
        <h1 class="text-xl font-semibold">Conversazione <?= htmlspecialchars((string)$conversation['public_id']) ?></h1>
        <div class="mt-3 flex flex-wrap gap-4 text-sm">
            <span>Stato <strong><?= $aiLabel($conversation['status']) ?></strong></span>
            <span>Settore <strong><?= $aiLabel($conversation['main_sector']) ?></strong></span>
            <span>Agente <strong><?= $aiLabel($agentKey) ?></strong></span>
            <span>Punteggio <strong><?= (int)$conversation['lead_score'] ?></strong></span>
            <span>Urgenza <strong><?= $aiLabel($conversation['urgency']) ?></strong></span>
            <span class="<?= $tempClass ?>">Interesse <strong><?= $aiLabel($tempLabel) ?></strong></span>
            <?php if (!empty($conversation['customer_phone'])): ?>
                <span>Telefono <strong><?= htmlspecialchars((string)$conversation['customer_phone']) ?></strong></span>
            <?php endif; ?>
            <?php if ($analytics): ?>
                <span>Esigenza <strong><?= $aiLabel($analytics['commercial_intent'] ?? null) ?></strong></span>
            <?php endif; ?>
        </div>
    </div>

    <p class="card text-sm"><strong>Ricontatto per questa richiesta</strong> ·
        <?= !empty($conversation['consent_privacy'])
            ? 'Autorizzato dal cliente.'
            : 'Nessun consenso registrato. Evita il ricontatto anche se suggerito dall’assistente.' ?>
    </p>

    <?php if ($analytics && !empty($analytics['recommended_next_action'])): ?>
        <div class="card bg-cy/5 border-l-4 border-cy">
            <p class="text-xs uppercase tracking-wide text-cy font-semibold mb-1">Suggerimento dell’assistente</p>
            <p class="text-sm"><?= htmlspecialchars((string)$analytics['recommended_next_action']) ?></p>
            <?php if (!empty($analytics['missing_for_human'])): ?>
                <p class="text-xs text-muted mt-2">Dati mancanti: <?= htmlspecialchars(implode(', ', $analytics['missing_for_human'])) ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($commercialReport): ?>
        <div class="card">
            <h2 class="font-semibold mb-3">Riepilogo commerciale</h2>
            <pre style="white-space:pre-wrap;overflow-wrap:anywhere" class="text-sm whitespace-pre-wrap font-mono bg-surface rounded p-3"><?= htmlspecialchars($commercialReport) ?></pre>
        </div>
    <?php endif; ?>

    <?php if ($analytics): ?>
        <div class="card">
            <h2 class="font-semibold mb-3">Analisi della conversazione</h2>
            <div class="grid gap-3 md:grid-cols-2 text-sm">
                <?php foreach ([
                    'Punto di forza' => $analytics['sales_angle'] ?? null,
                    'Motivo del passaggio a un operatore' => $analytics['handoff_reason'] ?? null,
                    'Tono rilevato' => $analytics['customer_emotion'] ?? null,
                    'Uso per videogiochi' => !empty($analytics['gaming_context']) ? 'sì' : null,
                ] as $label => $value): ?>
                    <?php if ($value): ?>
                        <div><span class="text-muted"><?= htmlspecialchars($label) ?>:</span> <strong><?= $aiLabel($value) ?></strong></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($analytics['cross_sell'])): ?>
                <p class="mt-3 text-xs text-muted">Servizi complementari
                    <?php foreach ($analytics['cross_sell'] as $cs): ?>
                        <span class="inline-block bg-surface rounded px-2 py-0.5 mr-1"><?= htmlspecialchars($cs) ?></span>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($conversation['summary'])): ?>
        <div class="card">
            <h2 class="font-semibold mb-2">Riepilogo per WhatsApp</h2>
            <pre style="white-space:pre-wrap;overflow-wrap:anywhere" class="text-sm whitespace-pre-wrap font-mono bg-surface rounded p-3"><?= htmlspecialchars((string)$conversation['summary']) ?></pre>
        </div>
    <?php endif; ?>

    <div class="card space-y-3">
        <h2 class="font-semibold">Messaggi</h2>
        <?php if (empty($messages)): ?>
            <p class="text-muted text-sm">Nessun messaggio disponibile.</p>
        <?php endif; ?>
        <?php foreach ($messages as $message): ?>
            <p class="text-sm">
                <strong class="<?= $message['role'] === 'user' ? 'text-cy' : '' ?>"><?= $aiLabel($message['role']) ?>:</strong>
                <?= nl2br(htmlspecialchars((string)$message['content'])) ?>
            </p>
        <?php endforeach; ?>
    </div>
</section>
