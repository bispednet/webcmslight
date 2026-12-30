<?php
declare(strict_types=1);

// Keep phone support independent of the shop database, login, chat and analytics.
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    return;
}
header('Content-Type: text/html; charset=utf-8');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
$invite = in_array($requestPath, ['/invita', '/en/invite'], true);
$en = str_starts_with($requestPath, '/en/');
$itUrl = $invite ? '/invita' : '/aiuto';
$enUrl = $invite ? '/en/invite' : '/en/help';
$url = 'https://bisped.net' . ($en ? $enUrl : $itUrl);
$help = $en ? 'https://bisped.net/en/help' : 'https://bisped.net/aiuto';
$t = static fn(string $it, string $eng): string => $en ? $eng : $it;
$title = $invite ? $t('Invita cliente', 'Invite customer') : $t('Aiuto PC | Teleassistenza Bisped Piombino con Birdesk Lite', 'PC help | Bisped Piombino remote support with Birdesk Lite');
$subject = $t('Assistenza remota con Birdesk', 'Remote support with Birdesk');
$message = $t('Sul PC da assistere, apri questo link e scarica Birdesk Lite.', 'On the PC that needs support, open this link and download Birdesk Lite.') . "\r\n" . $help;
$mailto = 'mailto:?subject=' . rawurlencode($subject) . '&amp;body=' . rawurlencode($message);
if ($invite) {
    header('X-Robots-Tag: noindex, nofollow');
}
?>
<!doctype html>
<html lang="<?= $en ? 'en' : 'it' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?></title>
<meta name="description" content="<?= $t('Assistenza a distanza sul tuo PC Windows con i tecnici Bisped di Piombino. Scarica Birdesk Lite e aprilo senza installazione.', 'Get help from Bisped Piombino on your Windows computer. Download and open Birdesk Lite without installing it.') ?>">
<link rel="canonical" href="<?= $url ?>">
<link rel="alternate" hreflang="it" href="https://bisped.net<?= $itUrl ?>">
<link rel="alternate" hreflang="en" href="https://bisped.net<?= $enUrl ?>">
<link rel="alternate" hreflang="x-default" href="https://bisped.net<?= $itUrl ?>">
<link rel="icon" href="/favicon.ico">
<link rel="stylesheet" href="/assets/css/aiuto.css?v=1">
<script defer src="/assets/js/aiuto.js?v=1"></script>
</head>
<body>
<header>
    <a href="<?= $en ? '/en/' : '/' ?>"><img src="/media/bisped/bisped_logo.png" alt="Bisped" width="147" height="32"></a>
    <a class="lang" href="<?= $en ? $itUrl : $enUrl ?>" lang="<?= $en ? 'it' : 'en' ?>"><?= $en ? 'Italiano' : 'English' ?></a>
</header>
<main>
<?php if ($invite): ?>
    <h1><?= $title ?></h1>
    <p class="lead"><?= $t('Al telefono', 'On the phone') ?></p>
    <blockquote><?= $t('«Cerchi <strong>Bisped Piombino</strong> su Google. Apra <strong>bisped.net</strong>, prema <strong>Aiuto PC</strong> in alto e poi <strong>Scarica Birdesk Lite</strong>.»', '“Search Google for <strong>Bisped Piombino</strong>. Open <strong>bisped.net</strong>, click <strong>PC help</strong> at the top, then <strong>Download Birdesk Lite</strong>.”') ?></blockquote>
    <details class="shortcut">
        <summary><?= $t('Non trova il sito?', 'Can’t find the site?') ?></summary>
        <?= $t('Con il browser aperto, prema', 'In the browser, press') ?> <kbd>Ctrl</kbd> + <kbd>L</kbd>,
        <?= $t('scriva', 'type') ?> <strong><?= $en ? 'bisped.net/en/help' : 'bisped.net/aiuto' ?></strong>
        <?= $t('e prema Invio.', 'and press Enter.') ?>
    </details>
    <p class="lead"><?= $t('Per email', 'By email') ?></p>
    <div class="message" id="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <div class="actions">
        <a class="primary" href="<?= $mailto ?>"><?= $t('Prepara email', 'Compose email') ?></a>
        <button id="copy" type="button" hidden><?= $t('Copia messaggio', 'Copy message') ?></button>
    </div>
    <p class="feedback" role="status" id="status"></p>
    <p class="secondary"><a href="<?= $help ?>"><?= $t('Vedi la pagina del cliente', 'View the customer page') ?></a></p>
<?php else: ?>
    <div id="phone" hidden>
        <h1><?= $t('Apri il link sul PC', 'Open this link on the PC') ?></h1>
        <p><?= $t('Sul computer Windows da assistere, vai su', 'On the Windows computer that needs help, go to') ?></p>
        <strong class="short"><?= $en ? 'bisped.net/en/help' : 'bisped.net/aiuto' ?></strong>
        <p><a class="primary" href="<?= $mailto ?>"><?= $t('Prepara email con il link', 'Compose email with link') ?></a></p>
    </div>
    <div id="computer">
        <h1><?= $t('Aiuto PC', 'PC help') ?></h1>
        <p class="intro"><?= $t('Sei al telefono con un tecnico Bisped?', 'On the phone with a Bisped technician?') ?></p>
        <a class="primary download" href="https://rd.bisped.net/download.php?lite=1">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></svg>
            <?= $t('Scarica Birdesk Lite', 'Download Birdesk Lite') ?>
        </a>
        <p class="hint"><?= $t('Windows a 64 bit · Non serve installarlo', '64-bit Windows · No installation required') ?></p>
        <ol role="list">
            <li role="listitem"><div><?= $t('Apri il file <strong>birdesk-lite</strong> appena scaricato.', 'Open the <strong>birdesk-lite</strong> file you just downloaded.') ?>
                <small><?= $t('Non lo trovi? Premi', 'Can’t find it? Press') ?> <kbd>Ctrl</kbd> + <kbd>J</kbd> <?= $t('nel browser.', 'in your browser.') ?></small></div></li>
            <li role="listitem"><div><?= $t('Leggi l’<strong>ID</strong> e la <strong>password monouso</strong> solo al tecnico che hai chiamato.', 'Read the <strong>ID</strong> and <strong>one-time password</strong> only to the technician you called.') ?></div></li>
        </ol>
        <details>
            <summary><?= $t('Il download non parte?', 'Download didn’t start?') ?></summary>
            <a href="https://rd.bisped.net/download.php?lite=local"><?= $t('Scarica dal link alternativo', 'Use the alternative download') ?></a>
        </details>
    </div>
<?php endif; ?>
</main>
<footer>
    <a class="tel" href="tel:+39056531136">Bisped Piombino · 0565 31136</a>
    <a href="<?= $en ? '/en/legal' : '/legal' ?>"><?= $t('Note legali', 'Legal') ?></a>
</footer>
</body>
</html>
