<?php
use App\Services\Contact\PublicForm;
use App\Services\Security\SpamGuard;
use App\Support\Flash;

$draft = PublicForm::draft('newsletter');
$success = Flash::pull('newsletter_success');
$error = Flash::pull('newsletter_error');
?>
<form method="post" action="<?= $en ? '/en/newsletter' : '/newsletter' ?>" class="space-y-3">
    <?php require __DIR__ . '/public-form-fields.php'; ?>
    <?php if ($success): ?>
        <p role="status"><?= PublicForm::escape($success) ?></p>
    <?php elseif ($error): ?>
        <p role="alert"><?= PublicForm::escape($error) ?></p>
    <?php endif; ?>
    <div>
        <label class="form-label" for="newsletter-name"><?= $en ? 'Your name' : 'Il tuo nome' ?></label>
        <input id="newsletter-name" type="text" name="name" required autocomplete="name" maxlength="120"
               value="<?= PublicForm::escape($draft['name'] ?? '') ?>" placeholder="Mario Rossi"
               class="form-input w-full" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
    </div>
    <div>
        <label class="form-label" for="newsletter-email">Email</label>
        <input id="newsletter-email" type="email" name="email" required autocomplete="email" maxlength="190"
               value="<?= PublicForm::escape($draft['email'] ?? '') ?>" placeholder="mario@email.it"
               class="form-input w-full" style="background:var(--c-bg);color:var(--c-txt);border-color:var(--c-border)">
    </div>
    <label class="block text-sm">
        <input type="checkbox" name="newsletter_consent" value="1" required>
        <?= $en ? 'I want to receive the bisp&d newsletter and offers by email.' : 'Voglio ricevere la newsletter e le offerte bisp&d via email.' ?>
    </label>
    <?= SpamGuard::turnstileWidget() ?>
    <button type="submit" class="btn-primary w-full"><?= $en ? 'Subscribe free →' : 'Iscriviti gratis →' ?></button>
</form>
<?= SpamGuard::turnstileScript() ?>
