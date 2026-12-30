<?php
/** @var array $appointments */
/** @var bool $calendarReady */
/** @var string|null $notice */
/** @var string|null $error */
/** @var string $csrfToken */
$canManage = \App\Services\Auth\CmsAccess::isAdmin();
$statusLabels = ['pending'=>'Da confermare', 'confirmed'=>'Confermato', 'cancelled'=>'Annullato', 'completed'=>'Concluso'];
$meetingLabels = ['negozio'=>'In negozio', 'meet'=>'Google Meet', 'whatsapp'=>'WhatsApp'];
$jobLabels = [
    'appointment.staff'=>'Appuntamento al negozio', 'appointment.customer'=>'Appuntamento al cliente',
    'contact.staff'=>'Messaggio al negozio', 'contact.customer'=>'Ricevuta al cliente',
    'withdrawal.staff'=>'Recesso al negozio', 'withdrawal.customer'=>'Recesso al cliente',
    'calendar.create'=>'Creazione evento', 'calendar.delete'=>'Rimozione evento',
    'newsletter.confirm'=>'Conferma iscrizione', 'newsletter.welcome'=>'Benvenuto nella newsletter',
];
$queueLabels = ['failed'=>'Non riuscito', 'retry'=>'Nuovo tentativo previsto', 'running'=>'In corso', 'pending'=>'In coda'];
$errorLabels = [
    'calendar_unavailable'=>'Calendario non disponibile', 'mail_not_accepted'=>'Email non accettata',
    'interrupted_check_delivery'=>'Invio interrotto. Verifica la consegna.',
];
?>

<section class="space-y-6">
    <div class="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
        <div>
            <?php if ($canManage): ?><p class="text-sm uppercase tracking-[0.2em] text-cy">Google Calendar</p><?php endif; ?>
            <h1 class="text-2xl font-semibold text-acc">Appuntamenti</h1>
        </div>
        <?php if ($canManage): ?>
        <span class="rounded-full border px-3 py-1 text-xs <?= $calendarReady ? 'border-emerald-500/30 text-emerald-200 bg-emerald-500/10' : 'border-yellow-500/30 text-yellow-200 bg-yellow-500/10' ?>">
            <?= $calendarReady ? 'Sincronizzazione attiva' : 'Calendario non configurato o disattivato' ?>
        </span>
        <?php endif; ?>
    </div>

    <?php if ($notice): ?><div class="card border-emerald-500/40 bg-emerald-500/10 text-emerald-100 text-sm"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($error): ?><div class="card border-red-500/40 bg-red-500/10 text-red-100 text-sm"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <?php if ($canManage && $canConnect): ?>
        <form class="card flex flex-wrap items-center justify-between gap-2 text-sm" method="post" action="/admin/appointments/calendar/connect">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <p>Autorizza Bisped a gestire gli eventi sul calendario principale del tuo account Google.</p>
            <button type="submit" class="btn-primary"><?= $calendarReady ? 'Ricollega' : 'Collega' ?> Google Calendar</button>
        </form>
    <?php endif; ?>

    <?php if ($canManage && !empty($queue)): ?>
        <details class="card">
            <summary>Notifiche e sincronizzazioni aperte (prime 100)</summary>
            <p class="text-sm my-3">Prima di riprovare un invio interrotto, verifica se il gestore ha già accettato il messaggio.</p>
            <?php foreach ($queue as $job): ?>
                <div class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                    <span><?= htmlspecialchars($jobLabels[$job['job_type']] ?? $job['job_type'], ENT_QUOTES, 'UTF-8') ?> #<?= (int)$job['entity_id'] ?>
                        · <?= htmlspecialchars($queueLabels[$job['status']] ?? $job['status'], ENT_QUOTES, 'UTF-8') ?>
                        · <?= (int)$job['attempts'] ?> <?= (int)$job['attempts'] === 1 ? 'tentativo' : 'tentativi' ?>
                        <?php if (!empty($job['last_error'])): ?>· <?= htmlspecialchars($errorLabels[$job['last_error']] ?? $job['last_error'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></span>
                    <?php if ($job['status'] === 'failed'): ?>
                        <form method="post" action="/admin/notifications/<?= (int)$job['id'] ?>/retry">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="rounded-md border px-3 py-2" type="submit">Riprova invio #<?= (int)$job['id'] ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </details>
    <?php endif; ?>
    <?php if (isset($paging)) \App\Core\View::renderPartial('admin/partials/paging', $paging); ?>
    <?php if (empty($appointments)): ?>
        <div class="card text-sm text-muted">Nessuna richiesta in questa vista.</div>
    <?php else: ?>
        <div class="grid gap-4">
            <?php foreach ($appointments as $appointment): ?>
                <article class="card space-y-4">
                    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <h2 class="text-lg font-semibold text-acc"><?= htmlspecialchars($appointment['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-muted"><?= htmlspecialchars($statusLabels[$appointment['status']] ?? $appointment['status'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="text-sm text-muted">
                                <?= htmlspecialchars($appointment['service_type'], ENT_QUOTES, 'UTF-8') ?> ·
                                <?= htmlspecialchars($meetingLabels[$appointment['meeting_type']] ?? $appointment['meeting_type'], ENT_QUOTES, 'UTF-8') ?> ·
                                <?= htmlspecialchars($appointment['starts_at'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="text-sm text-cy"><?= htmlspecialchars($appointment['email'], ENT_QUOTES, 'UTF-8') ?> <?= $appointment['phone'] ? '· ' . htmlspecialchars($appointment['phone'], ENT_QUOTES, 'UTF-8') : '' ?></p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <?php if (!in_array($appointment['status'], ['confirmed','completed'], true)): ?>
                                <form method="post" action="/admin/appointments/accept/<?= urlencode((string)$appointment['id']) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="rounded-md border border-emerald-500/30 px-3 py-2 text-sm text-emerald-200 hover:bg-emerald-500/10" type="submit">Accetta</button>
                                </form>
                            <?php endif; ?>
                            <?php if (!in_array($appointment['status'], ['cancelled','completed'], true)): ?>
                                <form method="post" action="/admin/appointments/reject/<?= urlencode((string)$appointment['id']) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="rounded-md border border-red-500/30 px-3 py-2 text-sm text-red-200 hover:bg-red-500/10" type="submit">Annulla</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($appointment['notes']): ?>
                        <p class="whitespace-pre-wrap text-sm leading-6 text-muted"><?= htmlspecialchars($appointment['notes'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($appointment['meet_url']): ?>
                        <a class="text-sm text-cy hover:underline" href="<?= htmlspecialchars($appointment['meet_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Apri Meet</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (isset($paging)) \App\Core\View::renderPartial('admin/partials/paging', $paging+['bottom'=>true]); ?>
</section>
