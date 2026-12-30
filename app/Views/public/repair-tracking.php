<?php
declare(strict_types=1);

$t = static fn(string $it, string $eng): string => $en ? $eng : $it;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$title = $t('Stato della riparazione', 'Repair status');
$ok = $result['result'] === 'ok';
$day = static function (string $iso) use ($en): string {
    $date = new DateTimeImmutable($iso);
    return $date->format($en ? 'j M Y' : 'd/m/Y');
};
if ($ok) {
    [$status, $next] = match ($result['state']) {
        100 => [$t('Dispositivo ricevuto', 'Device received'), $t('Il dispositivo è in attesa della diagnosi. Tieni a portata di mano la ricevuta.', 'Your device is awaiting assessment. Keep your receipt handy.')],
        200 => [$t('Preventivo da confermare', 'Quote awaiting your decision'), $t('Chiama il laboratorio per discutere il preventivo e decidere come procedere.', 'Call the workshop to discuss the quote and decide how to proceed.')],
        300 => [$t('In lavorazione', 'Work in progress'), $t('Stiamo lavorando sul dispositivo. Attendi il prossimo aggiornamento.', 'We are working on your device. Please wait for the next update.')],
        400 => [$t('In attesa di ricambi', 'Waiting for parts'), $t('La lavorazione riprenderà all’arrivo dei ricambi.', 'Work will resume when the parts arrive.')],
        450 => [$t('In laboratorio esterno', 'With a specialist workshop'), $t('Per informazioni sui tempi puoi contattare direttamente Bisped.', 'Contact Bisped for an update on timing.')],
        500 => [$t('Rientrato in negozio', 'Back at Bisped'), $t('Prima di passare in negozio, attendi la conferma di ritiro.', 'Please wait for collection confirmation before visiting.')],
        600 => [$t('Pronto per il ritiro', 'Ready for collection'), $t('Porta la ricevuta in negozio. Se vuoi conoscere l’esito prima del ritiro, chiamaci.', 'Bring your receipt to the shop. Call us if you want to discuss the outcome first.')],
        700 => [$t('Dispositivo riconsegnato', 'Device collected'), $t('Conserva la ricevuta per eventuali richieste di assistenza.', 'Keep your receipt in case you need further help.')],
        900 => [$t('Intervento annullato', 'Repair cancelled'), $t('Chiama il laboratorio per chiarimenti o per concordare il ritiro.', 'Call the workshop for details or to arrange collection.')],
    };
}
?>
<!doctype html>
<html lang="<?= $en ? 'en' : 'it' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive,nosnippet">
<meta name="referrer" content="no-referrer">
<?php if ($ok): ?><noscript><meta http-equiv="refresh" content="<?= $ttl ?>;url=<?= $path ?>"></noscript><?php endif; ?>
<title><?= $title ?> · Bisped Piombino</title>
<link rel="icon" href="/favicon.ico">
<link rel="stylesheet" href="/assets/css/aiuto.css?v=1">
<style nonce="<?= $escape($nonce) ?>">
h2{font-size:clamp(1.3rem,5vw,1.7rem);line-height:1.2;margin:0 0 .55rem;letter-spacing:-.02em}
section,form{padding:clamp(18px,4vw,28px);border:1px solid var(--line);border-radius:16px;margin-top:1.35rem}
section{background:var(--tint)}.result{border-left:5px solid var(--red)}
label{display:block;font-weight:650}input{display:block;width:100%;margin:7px 0 16px;padding:13px;border:1px solid #737d8e;border-radius:8px;font:inherit;color:inherit}
input:focus-visible{outline:3px solid #1661cd;outline-offset:3px}
form button{width:100%}.alert{margin:1rem 0;color:#981321;font-weight:600}
small{line-height:1.5;margin-top:14px}.actions{margin:1.5rem 0 0}
dl{display:flex;flex-wrap:wrap;gap:12px 32px;margin:20px 0 0}dt{color:var(--dim);font-size:1rem}dd{font-weight:600;margin:0}
.eyebrow{font-size:1rem;color:var(--red);font-weight:700;margin-bottom:10px}
</style>
</head>
<body>
<header>
    <a href="<?= $en ? '/en/' : '/' ?>"><img src="/media/bisped/bisped_logo.png" alt="Bisped" width="147" height="32"></a>
    <a class="lang" href="<?= $en ? '/riparazioni' : '/en/repairs' ?>" lang="<?= $en ? 'it' : 'en' ?>"><?= $t('English', 'Italiano') ?></a>
</header>
<main>
    <p class="eyebrow"><?= $t('Laboratorio di Piombino', 'Piombino workshop') ?></p>
    <h1><?= $title ?></h1>
    <?php if ($ok): ?>
    <section class="result" aria-labelledby="status">
        <h2 id="status"><?= $status ?></h2>
        <p><?= $next ?></p>
        <?php if ($result['created'] || $result['updated']): ?>
        <dl>
        <?php foreach (['created'=>$t('Presa in carico', 'Received'), 'updated'=>$t('Ultimo aggiornamento', 'Last update')] as $key=>$label): ?>
            <?php if ($result[$key]): ?><div><dt><?= $label ?></dt><dd><time datetime="<?= $escape($result[$key]) ?>"><?= $escape($day($result[$key])) ?></time></dd></div><?php endif; ?>
        <?php endforeach; ?>
        </dl>
        <?php endif; ?>
    </section>
    <small><?= $t('La schermata si chiude dopo due minuti. Se condividi il dispositivo, chiudila appena hai finito.', 'This view closes after two minutes. On a shared device, close it as soon as you finish.') ?></small>
    <p id="notice" role="status" aria-atomic="true"></p>
    <div class="actions">
        <a class="primary" id="close" href="<?= $path ?>"><?= $t('Chiudi la consultazione', 'Close status view') ?></a>
        <button type="button" id="extend" hidden><?= $t('Altri due minuti da ora', 'Keep open for two more minutes') ?></button>
    </div>
    <script nonce="<?= $escape($nonce) ?>">
    (() => {
        const close = document.getElementById('close');
        const extend = document.getElementById('extend');
        const notice = document.getElementById('notice');
        const clear = () => document.querySelector('.result')?.remove();
        const leave = () => { clear(); location.replace(close.href); };
        const duration = <?= $ttl * 1000 ?>;
        let deadline = Date.now() + duration;
        let timer;
        function check() {
            clearTimeout(timer);
            const remaining = deadline - Date.now();
            if (remaining <= 0) return leave();
            if (remaining <= 30000) {
                notice.textContent = <?= json_encode($t('La schermata sta per chiudersi. Puoi aggiungere tempo.', 'This view is about to close. You can add more time.')) ?>;
                timer = setTimeout(leave, remaining);
            } else {
                timer = setTimeout(check, remaining - 30000);
            }
        }
        close.addEventListener('click', event => { event.preventDefault(); leave(); });
        extend.hidden = false;
        extend.addEventListener('click', () => {
            if (Date.now() >= deadline) return leave();
            deadline = Date.now() + duration;
            notice.textContent = <?= json_encode($t('La schermata si chiuderà tra due minuti.', 'This view will close in two minutes.')) ?>;
            check();
        });
        window.addEventListener('pagehide', clear);
        window.addEventListener('pageshow', event => { if (event.persisted) leave(); });
        document.addEventListener('visibilitychange', check);
        check();
    })();
    </script>
    <?php elseif ($showForm): ?>
    <p><?= $t('Usa il codice di tracciamento stampato sulla ricevuta del laboratorio.', 'Use the tracking code on your workshop receipt.') ?></p>
    <?php if ($showPhone): ?>
    <p role="alert" class="alert"><?= $t('Verifica i dati sulla ricevuta e riprova. Per le vecchie schede può servire anche il cellulare registrato.', 'Check your receipt and try again. Older receipts may also need the mobile number on file.') ?></p>
    <?php elseif ($result['result'] === 'expired'): ?>
    <p role="alert" class="alert"><?= $t('Il modulo è scaduto. Inserisci di nuovo il codice.', 'This form has expired. Enter your code again.') ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $path ?>" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
        <label for="code"><?= $t('Codice di tracciamento', 'Tracking code') ?></label>
        <input id="code" name="code" minlength="6" maxlength="100" required spellcheck="false" autocapitalize="off" autocomplete="off" aria-describedby="privacy">
        <?php if ($showPhone): ?>
        <label for="phone"><?= $t('Cellulare completo, solo per vecchie ricevute', 'Full mobile number for older receipts only') ?></label>
        <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="off" maxlength="28">
        <?php endif; ?>
        <button class="primary" type="submit"><?= $t('Verifica lo stato', 'Check status') ?></button>
        <small id="privacy"><?= $t('Il codice e l’eventuale numero servono solo per questa verifica. Non inserire PIN o password del dispositivo. Il modulo scade dopo 10 minuti.', 'The code and any phone number are used only for this check. Do not enter your device PIN or password. This form expires after 10 minutes.') ?></small>
    </form>
    <?php else: ?>
    <section aria-labelledby="help">
        <h2 id="help"><?= $result['result'] === 'limited' ? $t('Attendi prima di riprovare', 'Please wait before trying again') : $t('Chiedi un aggiornamento al laboratorio', 'Ask the workshop for an update') ?></h2>
        <p><?= $result['result'] === 'limited'
            ? $t('Hai raggiunto il limite di tentativi. Riprova tra dieci minuti oppure chiamaci.', 'You have reached the attempt limit. Try again in ten minutes or call us.')
            : $t('La verifica online non è disponibile. Tieni la ricevuta a portata di mano e chiamaci per conoscere lo stato del dispositivo.', 'Online status checks are unavailable. Have your receipt handy and call us for an update on your device.') ?></p>
        <?php if ($available): ?><p class="secondary"><a href="<?= $path ?>"><?= $t('Torna al modulo', 'Back to the form') ?></a></p><?php endif; ?>
    </section>
    <?php endif; ?>
    <div class="actions">
        <a class="<?= !$available ? 'primary' : 'tel' ?>" href="tel:+39056531136"><?= $t('Chiama 0565 31136', 'Call +39 0565 31136') ?></a>
        <a class="lang" href="<?= $en ? '/en/find-us' : '/dove' ?>"><?= $t('Orari e indicazioni', 'Opening hours and directions') ?></a>
    </div>
</main>
<footer><span>Bisped · Piombino</span><a href="<?= $en ? '/en/contact' : '/contatti' ?>"><?= $t('Contatti', 'Contact us') ?></a></footer>
</body>
</html>
