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
        <p class="mt-5 max-w-2xl text-lg" style="color:var(--c-muted)">
            <?= $en
                ? 'Describe the problem. We will tell you if we can help remotely and agree on the cost before we start. Birdesk Lite is for Windows PCs. On a smartphone we guide you through the steps by phone.'
                : 'Descrivi il problema. Ti diciamo se possiamo aiutarti a distanza e concordiamo il costo prima di iniziare. Usiamo Birdesk Lite sui PC Windows. Sullo smartphone ti guidiamo per telefono.' ?>
        </p>
        <div class="mt-6 flex flex-wrap gap-4">
            <a href="tel:+39056531136" class="btn-primary"><?= $en ? 'Call +39' : 'Chiama' ?> 0565 31136</a>
            <a href="https://wa.me/393346582116" target="_blank" rel="noopener noreferrer" class="btn-outline">
                <?= $en ? 'Message us on WhatsApp' : 'Scrivi su WhatsApp' ?>
            </a>
            <a href="#richiesta" class="btn-outline"><?= $en ? 'Request a callback' : 'Chiedi di essere richiamato' ?></a>
        </div>
    </section>

    <!-- Come funziona -->
    <section data-animate>
        <h2 class="section-label mb-5"><?= $en ? 'How it works' : 'Come funziona' ?></h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="service-card">
                <div class="text-3xl font-black mb-3" style="color:var(--bisped-red)">01</div>
                <h3 class="font-display font-black mb-2" style="color:var(--c-acc)"><?= $en ? 'Call us first' : 'Chiamaci tu' ?></h3>
                <p class="text-sm" style="color:var(--c-muted)"><?= $en
                    ? 'Tell us the device and what you see. If you receive an unexpected invitation, close it and call the shop using the number on this page.'
                    : 'Dicci che dispositivo usi e cosa vedi. Se ricevi un invito inatteso, chiudilo e richiama il negozio al numero di questa pagina.' ?></p>
            </div>
            <div class="service-card">
                <div class="text-3xl font-black mb-3" style="color:var(--bisped-red)">02</div>
                <h3 class="font-display font-black mb-2" style="color:var(--c-acc)"><?= $en ? 'Windows PCs only' : 'Solo su PC Windows' ?></h3>
                <p class="text-sm" style="color:var(--c-muted)"><?= $en
                    ? 'Open PC Help only when the technician you called asks you to. Keep session codes private. Enter your own passwords.'
                    : 'Apri Aiuto PC solo quando te lo chiede il tecnico che hai chiamato. Tieni riservati i codici di sessione. Le password le digiti tu.' ?></p>
                <a href="/aiuto" class="btn-outline btn-sm mt-4"><?= $en ? 'PC Help · Birdesk Lite' : 'Aiuto PC · Birdesk Lite' ?></a>
            </div>
            <div class="service-card">
                <div class="text-3xl font-black mb-3" style="color:var(--bisped-red)">03</div>
                <h3 class="font-display font-black mb-2" style="color:var(--c-acc)"><?= $en ? 'Review the work together' : 'Verifichiamo il risultato' ?></h3>
                <p class="text-sm" style="color:var(--c-muted)"><?= $en
                    ? 'Stay at your PC. At the end we check the disconnection, review what we did and agree on any further steps. A workshop visit may be necessary.'
                    : 'Resta davanti al PC. Alla fine controlliamo la disconnessione, riepiloghiamo il lavoro e concordiamo eventuali altri passaggi. Se serve, proseguiamo in laboratorio.' ?></p>
            </div>
        </div>
    </section>

    <!-- Servizi teleassistenza -->
    <section data-animate>
        <h2 class="section-label mb-5"><?= $en ? 'What we can check remotely' : 'Cosa possiamo verificare a distanza' ?></h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php
            $services = $en ? [
                ['Viruses and malware', 'Assess suspicious behaviour and discuss scans and recovery options.'],
                ['Slow Windows PC', 'Check startup apps, disk space and updates.'],
                ['Printers', 'Review drivers, printer sharing and network settings.'],
                ['Email setup', 'Configure mail apps and test sending and receiving.'],
                ['Wi-Fi and networks', 'Check the connection and guide you through router and VPN settings.'],
                ['Backups and recovery', 'Check backups and discuss recovery options for missing files.'],
                ['Software updates', 'Check Windows Update, Office, drivers and antivirus software.'],
                ['Android and iPhone', 'We talk you through app settings over the phone. You operate the device.'],
                ['Office and PDF', 'Help with spreadsheets, documents, conversions and digital signatures.'],
            ] : [
                ['Virus e malware', 'Valutazione dei segnali sospetti, scansioni e possibilità di ripristino.'],
                ['Windows lento', 'Controllo dei programmi di avvio, dello spazio sul disco e degli aggiornamenti.'],
                ['Problemi stampante', 'Driver, condivisione della stampante e impostazioni di rete.'],
                ['Configurazione email', 'Impostazioni del programma di posta e prove di invio e ricezione.'],
                ['Wi-Fi e rete', 'Controlli sulla connessione e guida alle impostazioni di router e VPN.'],
                ['Backup e recupero', 'Verifica delle copie e valutazione delle possibilità di recupero dei file.'],
                ['Aggiornamenti software', 'Controllo di Windows Update, Office, driver e antivirus.'],
                ['Android e iPhone', 'Ti guidiamo al telefono nelle impostazioni delle app. I passaggi li esegui tu.'],
                ['Office e PDF', 'Supporto per fogli di calcolo, documenti, conversioni e firme digitali.'],
            ];
            foreach ($services as [$title, $desc]):
            ?>
            <div class="service-card">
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
                    <p class="text-xs mt-2" style="color:var(--c-muted)"><?= $en ? 'For example, email or printer setup.' : 'Per esempio, configurazione della posta o della stampante.' ?></p>
                </div>
                <div class="text-center py-4">
                    <div class="text-3xl font-black" style="color:var(--bisped-red)">€50</div>
                    <div class="font-bold mt-1" style="color:var(--c-acc)"><?= $en ? '60-minute session' : 'Sessione di 60 minuti' ?></div>
                    <p class="text-xs mt-2" style="color:var(--c-muted)"><?= $en ? 'For example, a complex setup or system restore.' : 'Per esempio, configurazioni complesse o ripristino del sistema.' ?></p>
                </div>
            </div>
            <p class="text-xs mt-4 text-center" style="color:var(--c-muted)"><?= $en
                ? 'We confirm the charge with you. Connection time can differ from work time. Payment after the session by Satispay, bank transfer or cash. Invoice available.'
                : 'Ti confermiamo il costo concordato. I minuti di collegamento possono differire dal tempo di lavoro. Saldo a fine intervento con Satispay, bonifico o contanti. Fattura disponibile.' ?></p>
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
                        <label class="form-label" for="support-phone"><?= $en ? 'Callback number' : 'Telefono per ricontattarti' ?></label>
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
                <button type="submit" class="btn-primary w-full"><?= $en ? 'Send support request' : 'Invia richiesta teleassistenza' ?></button>
                <p class="text-xs text-center" style="color:var(--c-muted)"><?= PublicForm::text('Ti ricontattiamo per concordare il prossimo passo.', 'We will contact you to agree on the next step.') ?></p>
            </form>
            <?= \App\Services\Security\SpamGuard::turnstileScript() ?>

            <!-- Side info -->
            <div class="space-y-4">
                <div class="service-card">
                    <h3 class="font-display font-black mb-2" style="color:var(--c-acc)"><?= $en ? 'When can we help?' : 'Quando possiamo aiutarti?' ?></h3>
                    <p class="text-sm leading-6" style="color:var(--c-muted)">
                        <?= $en ? 'We arrange the session with you. Contact us during' : 'Concordiamo con te la sessione. Contattaci negli' ?>
                        <a href="/dove" class="font-bold underline" style="color:var(--c-link)"><?= $en ? 'shop opening hours' : 'orari del negozio' ?></a>.
                    </p>
                </div>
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
                    <h3 class="font-display font-black mb-2" style="color:var(--c-acc)"><?= $en ? 'Before connecting' : 'Prima di collegarti' ?></h3>
                    <ul class="text-sm space-y-1" style="color:var(--c-muted)">
                        <li>✓ <?= $en ? 'An internet connection for remote access' : 'Connessione Internet per l’accesso remoto' ?></li>
                        <li>✓ <?= $en ? 'Open Birdesk Lite on Windows only with your technician' : 'Birdesk Lite su Windows solo con il tecnico' ?></li>
                        <li>✓ <?= $en ? 'Keep session codes out of messages and forms' : 'Nessun codice di sessione in messaggi e moduli' ?></li>
                        <li>✓ <?= $en ? 'Enter passwords yourself and check the session has ended' : 'Digita tu le password e verifica la fine della sessione' ?></li>
                    </ul>
                    <a class="mt-4 inline-flex text-sm font-bold underline" style="color:var(--c-link)" href="<?= $en ? '/en/repairs' : '/riparazioni' ?>"><?= $en ? 'Track a workshop repair' : 'Segui una riparazione in laboratorio' ?> →</a>
                </div>
            </div>
        </div>
    </section>

</div>
