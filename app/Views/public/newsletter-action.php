<?php
use App\Services\Contact\PublicForm;
use App\Services\Security\Csrf;

$confirm = $action === 'confirm';
$title = $confirm
    ? PublicForm::text('Conferma l’iscrizione', 'Confirm subscription')
    : PublicForm::text('Annulla l’iscrizione', 'Unsubscribe');
$prefix = $en ? '/en' : '';
?>
<!doctype html>
<html lang="<?= $en ? 'en' : 'it' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?> · bisp&amp;d</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body style="background:var(--c-bg,#101114);color:var(--c-txt,#fff);font-family:system-ui,sans-serif">
<main class="info-card" style="max-width:32rem;margin:10vh auto;padding:2rem">
    <p class="section-label">Newsletter bisp&amp;d</p>
    <h1><?= $title ?></h1>
    <?php if ($ok === null): ?>
        <p><?= $confirm
            ? PublicForm::text('Riceverai offerte, novità e guide. Al massimo due email al mese.', 'Receive offers, updates and guides. Up to two emails per month.')
            : PublicForm::text('Conferma per interrompere le email della newsletter.', 'Confirm to stop receiving the newsletter.') ?></p>
        <form method="post" action="<?= $prefix ?>/newsletter/<?= PublicForm::escape($action) ?>">
            <input type="hidden" name="csrf_token" value="<?= PublicForm::escape(Csrf::token()) ?>">
            <input type="hidden" name="token" value="<?= PublicForm::escape($token) ?>">
            <button type="submit" class="btn-primary"><?= $title ?></button>
        </form>
    <?php elseif ($ok): ?>
        <p role="status"><?= $confirm ? PublicForm::text('Iscrizione confermata.', 'Subscription confirmed.')
            : PublicForm::text('Iscrizione annullata.', 'You are unsubscribed.') ?></p>
    <?php else: ?>
        <p role="alert"><?= http_response_code() === 503
            ? PublicForm::text('Servizio temporaneamente non disponibile. Riapri il link più tardi.', 'Service unavailable. Please reopen your link later.')
            : PublicForm::text('Link o sessione non validi. Riapri il link dell’ultima email o contattaci.', 'Invalid link or session. Open the link in your latest email or contact us.') ?></p>
        <a href="<?= $en ? '/en/contact' : '/contatti' ?>"><?= $en ? 'Contact us' : 'Contattaci' ?></a>
    <?php endif; ?>
    <p><a href="<?= $prefix ?>/"><?= $en ? 'Back to home' : 'Torna alla home' ?></a></p>
</main>
</body>
</html>
