<?php
use App\Services\Contact\PublicForm;
$draft = PublicForm::draft('appointment');
[$suggestedType, $serviceHint] = require __DIR__ . '/partials/service-context.php';
// Contact topics and appointment values differ. Translate only the visible labels.
$services = [
    'Assistenza tecnica' => PublicForm::text('Assistenza tecnica', 'Technical support'),
    'Consulenza acquisto' => PublicForm::text('Consulenza acquisto', 'Buying advice'),
    'Telefonia' => PublicForm::text('Telefonia', 'Mobile services'),
    'Connettivita' => PublicForm::text('Connettività', 'Connectivity'),
    'Energia' => PublicForm::text('Energia', 'Energy'),
    'Soluzioni business' => PublicForm::text('Soluzioni business', 'Business solutions'),
    'AI Agent' => PublicForm::text('Software e AI', 'Software and AI'),
];
$appointmentType = static fn(string $topic): string => match ($topic) {
    'Preventivo prodotto' => 'Consulenza acquisto',
    'Soluzioni aziendali' => 'Soluzioni business',
    'Connettività' => 'Connettivita',
    default => $topic,
};
$suggestedType = $appointmentType($suggestedType);
$requestedType = $draft['service_type'] ?? $_GET['service_type'] ?? '';
$selectedType = is_string($requestedType) ? $appointmentType(trim($requestedType)) : '';
if (!isset($services[$selectedType])) $selectedType = $suggestedType;
if ($selectedType !== $suggestedType) $serviceHint = '';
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
        <p class="text-lg leading-8" style="color:var(--c-muted)"><?= PublicForm::text('Proponi un orario e scegli se incontrarci in negozio, su Google Meet o via WhatsApp Business. Attendi la conferma prima di partire.', 'Suggest a time and choose an in-store visit, Google Meet or WhatsApp Business. Please wait for confirmation before travelling.') ?></p>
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
                        <?php foreach ($services as $value => $label): ?>
                            <option value="<?= PublicForm::escape($value) ?>"<?= $selectedType === $value ? ' selected' : '' ?>><?= PublicForm::escape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <label class="block">
                    <span class="form-label"><?= PublicForm::text('Modalità', 'Meeting type') ?></span>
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
                <textarea class="form-textarea" name="notes" aria-describedby="notes-guidance" maxlength="4000" rows="5" placeholder="<?= PublicForm::text('Cosa vuoi verificare durante l’incontro?', 'What would you like to cover during the meeting?') ?>" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)"><?= PublicForm::escape($draft['notes'] ?? $advice['note'] ?? '') ?></textarea>
                <span id="notes-guidance" class="block mt-2 text-sm text-muted">
                    <?= PublicForm::escape($serviceHint) ?>
                    <?= PublicForm::text('Evita password e codici di accesso.', 'Leave out passwords and access codes.') ?>
                </span>
            </label>

            <?= \App\Services\Security\SpamGuard::turnstileWidget(); ?>
            <button type="submit" class="btn-primary w-full" style="justify-content:center">Invia richiesta appuntamento</button>
        </form>
        <?= \App\Services\Security\SpamGuard::turnstileScript(); ?>
    </div>
</section>
