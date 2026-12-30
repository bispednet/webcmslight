<?php
use App\Services\Contact\PublicForm;
$draft = PublicForm::draft('support');
$old = static fn(string $field): string => PublicForm::escape($draft[$field] ?? '');
/** @var array $settings */
use App\Services\Security\Csrf;
use App\Support\Flash;
use App\Support\Session;

Session::ensureStarted();
$csrfToken = Csrf::token();
$en = \App\Support\I18n::currentLocale() === 'en';
$successMsg = Flash::pull('support_success');
$errorMsg   = Flash::pull('support_error');
?>

<div class="space-y-12">

    <!-- Hero -->
    <section class="py-6 tech-grid rounded-lg border px-8" style="border-color:var(--c-border);background:var(--c-surface)" data-animate>
        <div class="section-label mb-5"><?= $en ? 'Piombino workshop' : 'Laboratorio di Piombino' ?></div>
        <h1 class="font-display text-4xl font-black md:text-5xl" style="color:var(--c-acc)">
            <?= $en ? 'Remote support' : 'Teleassistenza' ?><br>
            <span style="color:var(--bisped-red)"><?= $en ? 'with a technician' : 'con un tecnico' ?></span>
        </h1>
        <p class="mt-3 max-w-2xl text-base" style="color:var(--c-muted)">
            <?= $en ? 'Remote access on Windows only. For smartphones, we guide you by phone. We agree on the cost first.' : 'Accesso remoto solo su PC Windows. Sullo smartphone ti guidiamo per telefono. Concordiamo prima il costo.' ?>
        </p>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="tel:+39056531136" class="btn-primary"><?= $en ? 'Call +39' : 'Chiama' ?> 0565 31136</a>
            <a href="https://wa.me/393346582116" target="_blank" rel="noopener noreferrer" class="btn-outline">
                WhatsApp
            </a>
            <a href="#richiesta" class="btn-outline"><?= $en ? 'Request a callback' : 'Fatti richiamare' ?></a>
        </div>
    </section>

    <!-- Come funziona -->
    <section data-animate>
        <h2 class="section-label mb-5"><?= $en ? 'How it works' : 'Come funziona' ?></h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="service-card">
                <div class="text-xl font-black mb-2" style="color:var(--bisped-red)">01</div>
                <h3 class="font-display font-black mb-2" style="color:var(--c-acc)"><?= $en ? 'Call us first' : 'Chiamaci tu' ?></h3>
                <p class="text-sm" style="color:var(--c-muted)"><?= $en
                    ? 'Tell us what happened. If you weren’t expecting an invitation, close it and call the shop.'
                    : 'Descrivi il problema. Se ricevi un invito inatteso, chiudilo e chiama il negozio.' ?></p>
            </div>
            <div class="service-card">
                <div class="text-xl font-black mb-2" style="color:var(--bisped-red)">02</div>
                <h3 class="font-display font-black mb-2" style="color:var(--c-acc)"><?= $en ? 'Windows PCs only' : 'Solo su PC Windows' ?></h3>
                <p class="text-sm" style="color:var(--c-muted)"><?= $en
                    ? 'Open PC Help only when the technician you called asks. Keep session codes private.'
                    : 'Apri Aiuto PC solo su richiesta del tecnico che hai chiamato. Tieni i codici riservati.' ?></p>
                <a href="/aiuto" class="btn-outline btn-sm mt-4"><?= $en ? 'PC Help · Birdesk Lite' : 'Aiuto PC · Birdesk Lite' ?></a>
            </div>
            <div class="service-card">
                <div class="text-xl font-black mb-2" style="color:var(--bisped-red)">03</div>
                <h3 class="font-display font-black mb-2" style="color:var(--c-acc)"><?= $en ? 'Stay at your PC' : 'Resta al PC' ?></h3>
                <p class="text-sm" style="color:var(--c-muted)"><?= $en
                    ? 'Enter passwords yourself. Check the result and make sure the session has ended.'
                    : 'Digita tu le password. Verifica il risultato e controlla che la sessione sia chiusa.' ?></p>
            </div>
        </div>
    </section>

    <!-- Servizi teleassistenza -->
    <section data-animate>
        <h2 class="section-label mb-5"><?= $en ? 'What we can check' : 'Cosa possiamo verificare' ?></h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php
            $services = $en ? [
                ['Windows', 'Slow startup, disk space and updates.'],
                ['Viruses', 'Suspicious messages and scans.'],
                ['Printers', 'Connection and test prints.'],
                ['Email', 'Account setup and test messages.'],
                ['Wi-Fi', 'Connection and router settings.'],
                ['Backups', 'Check copies and file recovery options.'],
                ['Software', 'Office, antivirus and driver updates.'],
                ['Android and iPhone', 'We guide you by phone.'],
                ['Office and PDF', 'Documents, conversions and signatures.'],
            ] : [
                ['Windows', 'Avvio lento, spazio e aggiornamenti.'],
                ['Virus', 'Avvisi sospetti e scansioni.'],
                ['Stampanti', 'Collegamento e prove di stampa.'],
                ['Email', 'Configurazione e prove di invio.'],
                ['Wi-Fi', 'Connessione e impostazioni del router.'],
                ['Backup', 'Verifica delle copie e recupero dei file.'],
                ['Software', 'Aggiornamenti di Office, antivirus e driver.'],
                ['Android e iPhone', 'Ti guidiamo per telefono.'],
                ['Office e PDF', 'Documenti, conversioni e firme.'],
            ];
            foreach ($services as [$title, $desc]):
            ?>
            <div class="service-card" style="padding:1rem">
                <h3 class="font-display font-black text-sm mb-1" style="color:var(--c-acc)"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="text-sm" style="color:var(--c-muted)"><?= htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Tariffe -->
    <section data-animate>
        <div class="info-card" style="border-color:rgba(209,25,32,.2)">
            <h2 class="section-label mb-4"><?= $en ? 'Indicative prices' : 'Tariffe orientative' ?></h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="text-center py-4">
                    <div class="text-3xl font-black" style="color:var(--bisped-red)"><?= $en ? 'First' : 'Prima' ?></div>
                    <div class="font-bold mt-1" style="color:var(--c-acc)"><?= $en ? 'Phone assessment' : 'Valutazione telefonica' ?></div>
                    <p class="text-xs mt-2" style="color:var(--c-muted)"><?= $en ? 'We agree on the checks and any diagnostic charge.' : 'Concordiamo le verifiche e l’eventuale costo della diagnosi.' ?></p>
                </div>
                <div class="text-center py-4 border-x" style="border-color:var(--c-border)">
                    <div class="text-3xl font-black" style="color:var(--bisped-red)">€30</div>
                    <div class="font-bold mt-1" style="color:var(--c-acc)"><?= $en ? '30-minute session' : 'Sessione di 30 minuti' ?></div>
                    <p class="text-xs mt-2" style="color:var(--c-muted)"><?= $en ? 'Email or printer setup' : 'Posta o stampante' ?></p>
                </div>
                <div class="text-center py-4">
                    <div class="text-3xl font-black" style="color:var(--bisped-red)">€50</div>
                    <div class="font-bold mt-1" style="color:var(--c-acc)"><?= $en ? '60-minute session' : 'Sessione di 60 minuti' ?></div>
                    <p class="text-xs mt-2" style="color:var(--c-muted)"><?= $en ? 'System restore' : 'Ripristino del sistema' ?></p>
                </div>
            </div>
            <p class="text-xs mt-4 text-center" style="color:var(--c-muted)"><?= $en
                ? 'Work time can differ from connection time. Pay afterwards by Satispay, bank transfer or cash. Invoice available.'
                : 'Il tempo di lavoro può differire da quello di collegamento. Saldo a fine intervento con Satispay, bonifico o contanti. Fattura disponibile.' ?></p>
        </div>
    </section>

    <!-- Form ticket -->
    <section id="richiesta" class="scroll-mt-28" data-animate>
        <h2 class="section-label mb-5"><?= $en ? 'Request remote support' : 'Richiedi teleassistenza' ?></h2>

        <?php if ($successMsg): ?>
            <div role="status" class="info-card info-card--accent mb-6">
                <p class="text-sm font-bold"><?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div role="alert" class="info-card mb-6" style="border-color:var(--bisped-red)">
                <p class="text-sm font-bold" style="color:var(--c-txt)"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <div class="grid gap-8 lg:grid-cols-[1fr_340px]">

            <form method="post" action="/contatti" class="info-card space-y-4">
                <?php require __DIR__ . '/../partials/public-form-fields.php'; ?>
                <input type="hidden" name="topic" value="Teleassistenza">
                <input type="hidden" name="form_kind" value="support">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label" for="support-name">Nome e cognome *</label>
                        <input type="text" id="support-name" name="name" value="<?= $old('name') ?>" required maxlength="120"
                               class="form-input w-full"
                               style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)"
                               placeholder="Mario Rossi">
                    </div>
                    <div>
                        <label class="form-label" for="support-email">Email *</label>
                        <input type="email" id="support-email" name="email" value="<?= $old('email') ?>" required maxlength="150"
                               class="form-input w-full"
                               style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)"
                               placeholder="mario@email.it">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label" for="support-phone"><?= $en ? 'Callback number' : 'Telefono per il richiamo' ?></label>
                        <input type="tel" id="support-phone" name="phone" value="<?= $old('phone') ?>" maxlength="20"
                               class="form-input w-full"
                               style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)"
                               placeholder="+39 0565 31136">
                    </div>
                    <div>
                        <label class="form-label" for="support-operating_system"><?= $en ? 'Operating system' : 'Sistema operativo' ?></label>
                        <select id="support-operating_system" name="operating_system" class="form-select w-full"
                                style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                            <option value="">— <?= $en ? 'Select' : 'Seleziona' ?> —</option>
                            <option value="Windows 11"<?= ($draft['operating_system'] ?? '') === 'Windows 11' ? ' selected' : '' ?>>Windows 11</option>
                            <option value="Windows 10"<?= ($draft['operating_system'] ?? '') === 'Windows 10' ? ' selected' : '' ?>>Windows 10</option>
                            <option value="macOS"<?= ($draft['operating_system'] ?? '') === 'macOS' ? ' selected' : '' ?>>macOS</option>
                            <option value="Android"<?= ($draft['operating_system'] ?? '') === 'Android' ? ' selected' : '' ?>>Android</option>
                            <option value="iOS / iPhone"<?= ($draft['operating_system'] ?? '') === 'iOS / iPhone' ? ' selected' : '' ?>>iOS / iPhone</option>
                            <option value="Linux"<?= ($draft['operating_system'] ?? '') === 'Linux' ? ' selected' : '' ?>>Linux</option>
                            <option value="Altro"<?= ($draft['operating_system'] ?? '') === 'Altro' ? ' selected' : '' ?>><?= PublicForm::text('Altro', 'Other') ?></option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="form-label" for="support-message"><?= $en ? 'Describe the problem' : 'Descrivi il problema' ?> *</label>
                    <textarea id="support-message" name="message" required rows="5" maxlength="2000"
                              class="form-textarea w-full"
                              style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border);color-scheme:dark"
                              aria-describedby="support-privacy" placeholder="<?= $en ? 'For example, the PC switches off after ten minutes.' : 'Per esempio, il PC si spegne dopo dieci minuti.' ?>"><?= $old('message') ?></textarea>
                    <p id="support-privacy" class="mt-2 text-sm text-muted"><?= $en ? 'Omit passwords, access codes and personal documents.' : 'Evita password, codici di accesso e documenti personali.' ?></p>
                </div>

                <?= \App\Services\Security\SpamGuard::turnstileWidget() ?>
                <button type="submit" class="btn-primary w-full"><?= $en ? 'Send request' : 'Invia richiesta' ?></button>
            </form>
            <?= \App\Services\Security\SpamGuard::turnstileScript() ?>

            <!-- Side info -->
            <div class="space-y-4">
                <div class="service-card">
                    <h3 class="font-display font-black mb-2" style="color:var(--c-acc)"><?= $en ? 'Direct contacts' : 'Contatti diretti' ?></h3>
                    <div class="space-y-2 text-sm">
                        <a href="https://wa.me/393346582116" target="_blank" rel="noopener"
                           class="flex items-center gap-2" style="color:var(--c-muted)">
                            <span style="color:#25d366">●</span> WhatsApp: 334 658 2116
                        </a>
                        <a href="tel:+39056531136" class="flex items-center gap-2" style="color:var(--c-muted)">
                            <span style="color:var(--bisped-red)">●</span> Tel: 0565 31136
                        </a>
                        <a href="mailto:negozio@bisped.net" class="flex items-center gap-2" style="color:var(--c-muted)">
                            <span style="color:var(--bisped-red)">●</span> negozio@bisped.net
                        </a>
                    </div>
                </div>
                <div class="service-card">
                    <h3 class="font-display text-sm font-black mb-3" style="color:var(--c-acc)"><?= $en ? 'Before connecting' : 'Prima di collegarti' ?></h3>
                    <p class="text-sm" style="color:var(--c-muted)"><?= $en ? 'Check your internet connection and have your PC ready when you call.' : 'Controlla la connessione internet e tieni il PC a portata di mano.' ?></p>
                    <a class="mt-3 inline-flex text-sm font-bold underline" style="color:var(--c-link)" href="/dove"><?= $en ? 'Shop hours' : 'Orari del negozio' ?> →</a>
                </div>
            </div>
        </div>
    </section>

</div>
