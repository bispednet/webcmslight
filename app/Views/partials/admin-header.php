<?php use App\Services\Cms\AdminMenu; ?>
<header class="cms-bar">
    <button class="cms-mobile" type="button" data-open-menu aria-controls="cms-sidebar" aria-label="Apri menu" aria-expanded="false"><?= AdminMenu::icon('menu') ?></button>
    <div class="cms-trail"><span><?= htmlspecialchars($section,ENT_QUOTES,'UTF-8') ?> &nbsp; / &nbsp; </span><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></div>
    <button type="button" data-theme aria-label="Tema chiaro" title="Cambia tema" aria-pressed="false"><?= AdminMenu::icon('theme') ?></button>
    <a href="/" target="_blank" rel="noopener" aria-label="Apri sito in una nuova scheda"><span>Apri sito</span><?= AdminMenu::icon('site') ?></a>
</header>
