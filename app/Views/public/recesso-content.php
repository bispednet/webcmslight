<?php
use App\Services\Contact\PublicForm;
$draft = PublicForm::draft('withdrawal');
$old = static fn(string $field): string => PublicForm::escape($draft[$field] ?? '');
/** @var array $settings */
/** @var string $csrfToken */
/** @var ?string $success */
/** @var ?string $error */

$email = $settings['contact_email'] ?? 'negozio@bisped.net';
?>

<div class="space-y-10">
    <section class="max-w-3xl" data-animate>
        <p class="section-label mb-5"><?= PublicForm::text('Diritto di recesso', 'Right of withdrawal') ?></p>
        <h1 class="font-display text-4xl font-black md:text-5xl" style="color:var(--c-acc)"><?= PublicForm::text('Recedere dal contratto qui.', 'Withdraw from your contract here.') ?></h1>
        <p class="mt-5 text-lg leading-8" style="color:var(--c-muted)">
            <?= PublicForm::text('Usa questa funzione online per comunicare il recesso da un contratto concluso a distanza con bisp&amp;d.', 'Use this form to withdraw from a distance contract with bisp&amp;d.') ?>
            <?= PublicForm::text('La ricevuta con contenuto, data e ora viene preparata per l’invio via email.', 'We prepare an email receipt with your declaration and the date and time of submission.') ?>
        </p>
    </section>

    <?php if ($success): ?>
        <div role="status" class="rounded border px-5 py-4 text-sm" style="background:rgba(34,197,94,.08);border-color:rgba(34,197,94,.30);color:var(--c-txt)">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php elseif ($error): ?>
        <div role="alert" class="rounded border px-5 py-4 text-sm" style="background:rgba(209,25,32,.08);border-color:rgba(209,25,32,.30);color:var(--c-txt)">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="grid gap-8 lg:grid-cols-[1.1fr_.9fr] lg:items-start">
        <section class="info-card" data-animate>
            <h2 class="font-display text-2xl font-black mb-6" style="color:var(--c-acc)"><?= PublicForm::text('Dichiarazione di recesso online', 'Online withdrawal declaration') ?></h2>
            <form method="post" action="<?= PublicForm::text('/recesso', '/en/withdrawal') ?>" class="space-y-5">
                <?php require __DIR__ . '/../partials/public-form-fields.php'; ?>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="form-label" for="withdrawal-name">Nome e cognome</label>
                        <input class="form-input" type="text" name="name" value="<?= $old('name') ?>" id="withdrawal-name" maxlength="120" required autocomplete="name" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                    </div>
                    <div>
                        <label class="form-label" for="withdrawal-email"><?= PublicForm::text('Email per la conferma', 'Confirmation email') ?></label>
                        <input class="form-input" type="email" name="email" value="<?= $old('email') ?>" id="withdrawal-email" maxlength="150" required autocomplete="email" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                    </div>
                </div>

                <div>
                    <label class="form-label" for="withdrawal-contract"><?= PublicForm::text('Ordine, contratto, preventivo o prodotto', 'Order, contract, quote or product') ?></label>
                    <input class="form-input" type="text" name="contract_ref" value="<?= $old('contract_ref') ?>" id="withdrawal-contract" maxlength="180" required placeholder="<?= PublicForm::text('Es. numero ordine, SKU, data acquisto o prodotto', 'Order number, SKU, purchase date or product') ?>" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
                </div>

                <div>
                    <label class="form-label" for="withdrawal-message"><?= PublicForm::text('Note facoltative', 'Optional notes') ?></label>
                    <textarea class="form-textarea" name="message" id="withdrawal-message" maxlength="1200" rows="5" placeholder="<?= PublicForm::text('Puoi aggiungere dettagli utili per identificare il contratto o il prodotto.', 'Add any details that help us identify the contract or product.') ?>" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)"><?= $old('message') ?></textarea>
                </div>

                <?= \App\Services\Security\SpamGuard::turnstileWidget(); ?>
                <button type="submit" class="btn-primary w-full" style="justify-content:center">
                    <?= PublicForm::text('Conferma recesso', 'Confirm withdrawal') ?>
                </button>
            </form>
            <?= \App\Services\Security\SpamGuard::turnstileScript(); ?>
        </section>

        <aside class="space-y-4" data-animate data-animate-delay="120">
            <div class="info-card">
                <h2 class="font-display text-xl font-black mb-4" style="color:var(--c-acc)"><?= PublicForm::text('Quando si applica', 'When it applies') ?></h2>
                <p class="text-sm leading-6" style="color:var(--c-muted)">
                    <?= PublicForm::text('Il consumatore può esercitare il recesso nei termini previsti dal Codice del Consumo per i contratti a distanza, salvo esclusioni di legge o prodotti personalizzati/attivati.', 'Consumers may withdraw within the time limits set by the Italian Consumer Code for distance contracts, subject to statutory exceptions or exclusions for customised or activated products.') ?>
                </p>
            </div>
            <div class="info-card">
                <h3 class="font-display text-base font-black mb-3" style="color:var(--c-acc)"><?= PublicForm::text('Contatti alternativi', 'Other ways to contact us') ?></h3>
                <div class="space-y-2 text-sm" style="color:var(--c-muted)">
                    <div>Email: <a href="mailto:<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" style="color:var(--bisped-red)"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></a></div>
                    <div>PEC: <a href="mailto:bisped@pec.it" style="color:var(--bisped-red)">bisped@pec.it</a></div>
                    <div><?= PublicForm::text('Telefono:', 'Phone:') ?> <a href="tel:+39056531136" style="color:var(--bisped-red)">0565 31136</a></div>
                </div>
            </div>
            <div class="info-card info-card--accent">
                <h3 class="font-display text-base font-black mb-3" style="color:var(--c-acc)"><?= PublicForm::text('Ricevuta su supporto durevole', 'Receipt for your records') ?></h3>
                <p class="text-sm leading-6" style="color:var(--c-muted)">
                    <?= PublicForm::text('Conserva il numero di pratica. Se non ricevi la conferma via email, contattaci indicando quel numero.', 'Keep your reference number. If you do not receive a confirmation email, contact us and quote that number.') ?>
                </p>
            </div>
        </aside>
    </div>
</div>
