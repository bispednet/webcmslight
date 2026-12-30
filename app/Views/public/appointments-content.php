<?php
use App\Services\Contact\PublicForm;
$draft = PublicForm::draft('appointment');
$old = static fn(string $field): string => PublicForm::escape($draft[$field] ?? '');
/** @var string $csrfToken */
/** @var string|null $success */
/** @var string|null $error */

$tomorrow = (new DateTimeImmutable('tomorrow', new DateTimeZone('Europe/Rome')))->format('Y-m-d');
?>

<section class="grid gap-10 lg:grid-cols-[.9fr_1.1fr] lg:items-start">
    <div class="space-y-6" data-animate>
        <p class="section-label">Agenda bisp&amp;d</p>
        <h1 class="font-display text-4xl font-black md:text-5xl" style="color:var(--c-acc)">Prenota una visita o una call.</h1>
        <p class="text-lg leading-8" style="color:var(--c-muted)">Scegli una fascia indicativa: il team controlla l’agenda Google condivisa e conferma l’appuntamento in negozio, su Google Meet o via WhatsApp Business.</p>
        <div class="info-card info-card--accent">
            <h2 class="font-display text-xl font-black mb-3" style="color:var(--c-acc)">Come funziona</h2>
            <p class="text-sm leading-6" style="color:var(--c-muted)"><?= PublicForm::text('Dopo l’invio ricevi un numero di pratica. Il negozio verifica l’orario e ti ricontatta per confermare la prenotazione.', 'After submitting the form you receive a reference number. Our team checks the time and contacts you to confirm your booking.') ?></p>
        </div>
    </div>

    <div class="info-card" data-animate data-animate-delay="120">
        <h2 class="font-display text-2xl font-black mb-6" style="color:var(--c-acc)">Richiedi appuntamento</h2>

        <?php if ($success): ?>
            <div role="status" class="rounded border px-4 py-3 text-sm mb-5" style="background:rgba(34,197,94,.08);border-color:rgba(34,197,94,.30);color:var(--c-txt)">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div role="alert" class="rounded border px-4 py-3 text-sm mb-5" style="background:rgba(209,25,32,.08);border-color:rgba(209,25,32,.30);color:var(--c-txt)">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post" action="/appuntamenti" class="space-y-5">
            <?php require __DIR__ . '/../partials/public-form-fields.php'; ?>

            <div class="grid gap-4 md:grid-cols-2">
                <label class="block">
                    <span class="form-label">Nome e cognome</span>
                    <input class="form-input" name="name" maxlength="150" value="<?= $old('name') ?>" required autocomplete="name" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                </label>
                <label class="block">
                    <span class="form-label">Email</span>
                    <input class="form-input" type="email" name="email" maxlength="190" value="<?= $old('email') ?>" required autocomplete="email" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                </label>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <label class="block">
                    <span class="form-label">Telefono / WhatsApp</span>
                    <input class="form-input" type="tel" name="phone" maxlength="80" value="<?= $old('phone') ?>" autocomplete="tel" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                </label>
                <label class="block">
                    <span class="form-label">Motivo</span>
                    <select class="form-select" name="service_type" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                        <option value="Assistenza tecnica"<?= ($draft['service_type'] ?? '') === 'Assistenza tecnica' ? ' selected' : '' ?>>Assistenza tecnica</option>
                        <option value="Consulenza acquisto"<?= ($draft['service_type'] ?? '') === 'Consulenza acquisto' ? ' selected' : '' ?>>Consulenza acquisto</option>
                        <option value="Telefonia"<?= ($draft['service_type'] ?? '') === 'Telefonia' ? ' selected' : '' ?>>Telefonia</option>
                        <option value="Connettivita"<?= ($draft['service_type'] ?? '') === 'Connettivita' ? ' selected' : '' ?>>Connettivita</option>
                        <option value="Energia"<?= ($draft['service_type'] ?? '') === 'Energia' ? ' selected' : '' ?>>Energia</option>
                        <option value="Soluzioni business"<?= ($draft['service_type'] ?? '') === 'Soluzioni business' ? ' selected' : '' ?>>Soluzioni business</option>
                    </select>
                </label>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <label class="block">
                    <span class="form-label">Modalita</span>
                    <select class="form-select" name="meeting_type" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                        <option value="negozio"<?= ($draft['meeting_type'] ?? '') === 'negozio' ? ' selected' : '' ?>>In negozio</option>
                        <option value="meet"<?= ($draft['meeting_type'] ?? '') === 'meet' ? ' selected' : '' ?>>Google Meet</option>
                        <option value="whatsapp"<?= ($draft['meeting_type'] ?? '') === 'whatsapp' ? ' selected' : '' ?>>WhatsApp</option>
                    </select>
                </label>
                <label class="block">
                    <span class="form-label">Data</span>
                    <input class="form-input" type="date" name="date" value="<?= $old('date') ?>" min="<?= htmlspecialchars($tomorrow, ENT_QUOTES, 'UTF-8') ?>" required style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                </label>
                <label class="block">
                    <span class="form-label">Ora</span>
                    <input class="form-input" type="time" name="time" value="<?= $old('time') ?>" min="09:00" max="19:00" step="900" required style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                </label>
            </div>

            <label class="block">
                <span class="form-label">Note utili</span>
                <textarea class="form-textarea" name="notes" maxlength="4000" rows="5" placeholder="Raccontaci modello dispositivo, urgenza, operatore o obiettivo della call." style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)"><?= $old('notes') ?></textarea>
            </label>

            <?= \App\Services\Security\SpamGuard::turnstileWidget(); ?>
            <button type="submit" class="btn-primary w-full" style="justify-content:center">Invia richiesta appuntamento</button>
        </form>
        <?= \App\Services\Security\SpamGuard::turnstileScript(); ?>
    </div>
</section>
