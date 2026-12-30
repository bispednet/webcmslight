<?php
use App\Services\Auth\CmsAccess;

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$number = static fn(mixed $v): string => $v === null ? '—' : number_format((int)$v, 0, ',', '.');
$weekdays = ['lunedì','martedì','mercoledì','giovedì','venerdì','sabato','domenica'];
$months = ['gennaio','febbraio','marzo','aprile','maggio','giugno','luglio','agosto','settembre','ottobre','novembre','dicembre'];
$today = ucfirst($weekdays[(int)$now->format('N')-1]) . ' ' . $now->format('j') . ' '
    . $months[(int)$now->format('n')-1] . ' ' . $now->format('Y');
$icon = static function (string $name): string {
    $path = match ($name) {
        'case'=>'M3 7h18v13H3z M9 7V4h6v3 M3 11q9 5 18 0 M12 12v3',
        'calendar'=>'M4 5h16v16H4z M8 3v4m8-4v4M4 10h16 M8 14h2m4 0h2m-8 3h2',
        'mail'=>'M3 5h18v14H3z M3 6l9 7 9-7',
        'edit'=>'M14 5l5 5M4 20l5-1L21 7l-4-4L5 15z M13 20h8',
        'alert'=>'M12 3L2 20h20z M12 9v4m0 3v.2',
        'check'=>'M4 12l5 5L20 6',
        'arrow'=>'M5 12h14m-6-6 6 6-6 6',
        'chevron'=>'M6 9l6 6 6-6',
        'clock'=>'M12 3a9 9 0 1 1 0 18 9 9 0 1 1 0-18 M12 7v5l3 2',
        'bars'=>'M4 19V9h3v10zM11 19V4h3v15zM18 19v-7h3v7z',
        'plus'=>'M12 5v14M5 12h14',
        'access'=>'M12 3l8 3v6q0 6-8 9-8-3-8-9V6z M9 12l2 2 4-4',
        'sync'=>'M20 5v5h-5M4 19v-5h5M4 9a9 9 0 0 1 16 1M20 15a9 9 0 0 1-16-1',
        'layers'=>'M12 3L2 8l10 5 10-5z M3 12l9 5 9-5M3 16l9 5 9-5',
    };
    return '<svg class="ops-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$path.'"/></svg>';
};
$cards = [
    ['/admin/commercial','case','Pratiche aperte',$cases['active']??null,$number($cases['fresh']??null).' in fase iniziale'],
    ['/admin/appointments?filter=pending','calendar','Appuntamenti in attesa',$agenda['pending']??null,$number($agenda['today']??null).(($agenda['today']??0)==1?' confermato per oggi':' confermati per oggi')],
    ['/admin/messages?filter=new','mail','Messaggi da leggere',$messages,'Escluse le copie della chat'],
    ['/admin/marketing?tab=desk&state=draft','edit','Bozze social',$social['drafts']??null,$number($social['queued']??null).' in coda di pubblicazione'],
];
$warnings = $monitor['warnings'] ?? [];
$catalog = $monitor['catalog'] ?? null;
$syncIssue = !empty($catalog['warning']);
$checks = count($warnings) + (int)$syncIssue;
$week = $cases['week'] ?? [];
$peak = $week ? max(1, max($week)) : 1;
$priorities = [];
if (!empty($cases['overdue'])) $priorities[] = ['/admin/commercial', $number($cases['overdue']).($cases['overdue']==1?' pratica scaduta o ferma':' pratiche scadute o ferme')];
if (!empty($social['review'])) $priorities[] = ['/admin/marketing?tab=desk&state=review', $number($social['review']).($social['review']==1?' pubblicazione da verificare':' pubblicazioni da verificare')];
if ($checks) $priorities[] = ['#stato-servizi', $checks===1?'Un controllo sui servizi':$checks.' controlli sui servizi'];
?>
<link rel="stylesheet" href="/assets/css/dashboard.css?v=1">
<div class="ops-board">
    <div class="ops-head">
        <div>
            <p class="ops-date"><?= $e($today) ?></p>
            <h1>Oggi in negozio</h1>
        </div>
        <div class="ops-buttons">
            <?php if (CmsAccess::allows('/admin/marketing')): ?>
                <a class="ops-button" href="/admin/marketing?tab=editor"><?= $icon('plus') ?> Nuova bozza</a>
            <?php endif ?>
            <?php if (CmsAccess::allows('/admin/commercial')): ?>
                <a class="ops-button ops-primary" href="/admin/commercial">Apri pratiche <?= $icon('arrow') ?></a>
            <?php endif ?>
        </div>
    </div>

    <section class="ops-kpis" aria-label="Riepilogo del lavoro">
        <?php foreach ($cards as [$url,$symbol,$label,$value,$hint]): if (!CmsAccess::allows($url)) continue; ?>
            <a class="ops-panel ops-kpi" href="<?= $e($url) ?>">
                <span class="ops-kpi-top"><span class="ops-symbol ops-<?= $symbol ?>"><?= $icon($symbol) ?></span><?= $icon('arrow') ?></span>
                <span class="ops-label"><?= $e($label) ?></span>
                <strong><?= $number($value) ?></strong>
                <span class="ops-hint"><?= $value===null?'Dato non disponibile':$e($hint) ?></span>
            </a>
        <?php endforeach ?>
    </section>

    <?php if ($priorities): ?>
        <section class="ops-alerts" aria-labelledby="ops-priorities">
            <h2 id="ops-priorities"><?= $icon('alert') ?> Priorità</h2>
            <?php foreach ($priorities as [$url,$label]): ?>
                <a href="<?= $e($url) ?>"><?= $e($label) ?> <?= $icon('arrow') ?></a>
            <?php endforeach ?>
        </section>
    <?php endif ?>

    <div class="ops-columns">
        <?php if (CmsAccess::allows('/admin/commercial')): ?>
        <section class="ops-panel ops-week" aria-labelledby="ops-requests">
            <div class="ops-card-head">
                <h2 id="ops-requests"><?= $icon('bars') ?> Nuove richieste</h2>
                <span class="ops-caption">Ultimi 7 giorni</span>
            </div>
            <?php if (!$week): ?>
                <p class="ops-empty">Dati delle pratiche non disponibili.</p>
            <?php else: ?>
                <p class="ops-total"><strong><?= $number(array_sum($week)) ?></strong> <?= array_sum($week)===1?'pratica principale':'pratiche principali' ?></p>
                <ol class="ops-graph" aria-label="Pratiche aperte per giorno">
                    <?php foreach ($week as $day=>$value):
                        $date = new DateTimeImmutable($day);
                        $isToday = $day===$now->format('Y-m-d');
                        $label = $weekdays[(int)$date->format('N')-1];
                    ?>
                        <li <?= $isToday?'aria-current="date"':'' ?>>
                            <span class="ops-bar-track">
                                <b><?= $number($value) ?></b>
                                <span class="ops-bar" style="--level:<?= round($value*100/$peak,3) ?>%" aria-hidden="true"></span>
                            </span>
                            <time datetime="<?= $e($day) ?>" aria-label="<?= $e($label.' '.$date->format('d/m/Y')) ?>">
                                <?= $isToday?'Oggi':ucfirst(substr($label,0,3)) ?>
                            </time>
                        </li>
                    <?php endforeach ?>
                </ol>
            <?php endif ?>
            <a class="ops-foot-link" href="/admin/commercial?report=campaigns">Risultati delle campagne <?= $icon('arrow') ?></a>
        </section>
        <?php endif ?>

        <?php if (CmsAccess::allows('/admin/appointments')): ?>
        <section class="ops-panel ops-agenda" aria-labelledby="ops-appointments">
            <div class="ops-card-head">
                <h2 id="ops-appointments"><?= $icon('calendar') ?> Prossimi appuntamenti</h2>
            </div>
            <?php if (!$upcoming): ?>
                <p class="ops-empty"><?= $upcoming===null?'Agenda non disponibile.':'Nessun appuntamento in programma.' ?></p>
            <?php else: ?>
                <ol>
                    <?php foreach ($upcoming as $booking):
                        $slot = new DateTimeImmutable($booking['starts_at'], $now->getTimezone());
                        $label = match ($slot->format('Y-m-d')) {
                            $now->format('Y-m-d')=>'Oggi',
                            $now->modify('+1 day')->format('Y-m-d')=>'Domani',
                            default=>$slot->format($slot->format('Y')===$now->format('Y')?'d/m':'d/m/Y'),
                        };
                        $confirmed = $booking['status']==='confirmed';
                        $kind = ['negozio'=>'In negozio','meet'=>'Google Meet','whatsapp'=>'WhatsApp'][$booking['meeting_type']] ?? 'Appuntamento';
                    ?>
                        <li>
                            <time datetime="<?= $e($slot->format(DATE_ATOM)) ?>"><?= $slot->format('H:i') ?><small><?= $e($label) ?></small></time>
                            <span><?= $e($kind) ?><small>n. <?= (int)$booking['id'] ?></small></span>
                            <span class="ops-state <?= $confirmed?'ops-ok':'ops-warn' ?>"><?= $confirmed?'Confermato':'Da confermare' ?></span>
                        </li>
                    <?php endforeach ?>
                </ol>
            <?php endif ?>
            <a class="ops-foot-link" href="/admin/appointments">Gestisci agenda <?= $icon('arrow') ?></a>
        </section>
        <?php endif ?>
    </div>

    <?php if ($monitor): ?>
    <div class="ops-columns" id="stato-servizi">
        <section class="ops-panel ops-jobs" aria-labelledby="ops-jobs">
            <div class="ops-card-head">
                <h2 id="ops-jobs"><?= $icon('clock') ?> Servizi automatici</h2>
                <span class="ops-state <?= $warnings?'ops-warn':'ops-ok' ?>"><?= $warnings?'Da verificare':'Nessun avviso' ?></span>
            </div>
            <?php if ($warnings): ?>
                <ul>
                    <?php foreach ($warnings as $alert):
                        $url = match (true) {
                            str_contains($alert,'incassi')=>'/admin/payments',
                            str_contains($alert,'notifiche')=>'/admin/appointments',
                            str_contains($alert,'catalogo')=>'/admin/products',
                            default=>'/admin/ingest',
                        };
                    ?>
                        <li><a href="<?= $e($url) ?>"><?= $icon('alert') ?><span><?= $e($alert) ?></span><?= $icon('arrow') ?></a></li>
                    <?php endforeach ?>
                </ul>
            <?php else: ?>
                <p class="ops-empty">Nessun ritardo o errore rilevato dai controlli automatici.</p>
            <?php endif ?>
            <div class="ops-links">
                <a href="/admin/ingest">Redazione</a>
                <a href="/admin/appointments">Notifiche</a>
                <a href="/admin/payments">Pagamenti</a>
            </div>
        </section>
        <section class="ops-panel ops-sync" aria-labelledby="ops-sync">
            <div class="ops-card-head">
                <h2 id="ops-sync"><?= $icon('sync') ?> Catalogo</h2>
                <span class="ops-state <?= $syncIssue?'ops-warn':'ops-ok' ?>"><?= $syncIssue?'Da verificare':'Aggiornato' ?></span>
            </div>
            <?php if (empty($catalog['schema_ready'])): ?>
                <p class="ops-empty">Stato del catalogo non disponibile. Controlla le migrazioni.</p>
            <?php else: ?>
                <p class="ops-copy"><?= $syncIssue?'Gli articoli senza prezzo e disponibilità verificati restano esclusi dalla vendita.':'Prezzi e disponibilità verificati dal fornitore.' ?></p>
                <dl>
                    <div><dt>Ultima sincronizzazione riuscita (UTC)</dt><dd><?= $e($catalog['last_success_utc']??'Nessuna') ?></dd></div>
                    <div><dt>Dati scaduti</dt><dd><?= $number($catalog['expired']) ?></dd></div>
                    <div><dt>Articoli ritirati</dt><dd><?= $number($catalog['retired']) ?></dd></div>
                </dl>
                <?php
                // Technical failures may include provider URLs and SQL. Show only known operational details.
                $syncMessage = match ($catalog['last']['status'] ?? '') {
                    'failed' => 'Ultimo tentativo non riuscito. Consulta il registro delle sincronizzazioni.',
                    'partial' => 'L’ultimo aggiornamento ha interessato solo una parte del catalogo.',
                    'degraded' => 'Aggiornamento completato con errori nei prodotti o nelle immagini.',
                    default => null,
                };
                if (preg_match('/^Errori dettagli prodotti: ([0-9]+). Errori immagini: ([0-9]+).$/D', (string)($catalog['last']['error_message'] ?? ''), $counts)) {
                    $syncMessage = 'Errori nei prodotti '.$counts[1].' · Errori nelle immagini '.$counts[2];
                }
                if ($syncMessage !== null): ?>
                    <p class="ops-copy ops-warn"><?= $e($syncMessage) ?></p>
                <?php endif ?>
            <?php endif ?>
            <a class="ops-foot-link" href="/admin/products">Apri catalogo <?= $icon('arrow') ?></a>
        </section>
    </div>
    <?php endif ?>

    <section class="ops-panel ops-inventory" aria-labelledby="ops-inventory">
        <h2 id="ops-inventory"><?= $icon('layers') ?> Contenuti del sito</h2>
        <div>
            <?php foreach ($inventory as $item): ?>
                <a href="<?= $e($item['url']) ?>"><span><?= $e($item['label']) ?></span><strong><?= $number($item['value']) ?></strong><?= $icon('arrow') ?></a>
            <?php endforeach ?>
        </div>
    </section>

    <?php if ($monitor): ?>
        <details class="ops-panel ops-sessions">
            <summary><?= $icon('access') ?> Accessi recenti <?= $icon('chevron') ?></summary>
            <?php if (!$monitor['sessions']): ?>
                <p class="ops-empty"><?= $monitor['sessions']===null?'Registro accessi non disponibile.':'Nessun accesso registrato.' ?></p>
            <?php else: ?>
                <ul>
                    <?php foreach ($monitor['sessions'] as $session): ?>
                        <li>
                            <span><b><?= $e($session['display_name']??'Operatore') ?></b><small>Sessione n. <?= (int)$session['id'] ?></small></span>
                            <span><small>Indirizzo IP</small><?= $e($session['ip_address']??'Non disponibile') ?></span>
                            <span><small>Accesso</small><?= $e($session['created_at']) ?></span>
                            <span><small><?= $session['valid']?'Scadenza':'Scaduta il' ?></small><?= $e($session['expires_at']) ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </details>
    <?php endif ?>
    <p class="ops-snapshot">Dati aggiornati alle <?= $now->format('H:i') ?> · Ora di Roma</p>
</div>
