<?php
use App\Services\Auth\CmsAccess;
use App\Services\Cms\AdminMenu;

$escape=static fn($s)=>htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<aside id="cms-sidebar" aria-label="Menu di amministrazione">
    <div class="cms-identity">
        <a href="/admin/dashboard">
            <img src="/media/bisped/bisped_logo_square.png" width="36" height="36" alt="">
            <strong>Bisped</strong><span>CMS</span>
        </a>
        <button type="button" class="cms-mobile" data-close-menu aria-label="Chiudi menu"><?= AdminMenu::icon('close') ?></button>
    </div>
    <label class="cms-search">
        <?= AdminMenu::icon('search') ?>
        <input type="search" id="cms-search" placeholder="Cerca nel menu" aria-label="Cerca nel menu" autocomplete="off" aria-controls="cms-nav">
        <kbd>Ctrl K</kbd>
    </label>
    <nav id="cms-nav" aria-label="Pannello">
        <?php foreach ($menu as $group=>$links): ?>
            <section>
                <h2><?= $escape($group) ?></h2>
                <?php foreach ($links as $slug=>$label): ?>
                    <a href="/admin/<?= $slug ?>" <?= $active===$slug?'aria-current="page"':'' ?>>
                        <?= AdminMenu::icon($slug) ?><?= $escape($label) ?>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
        <p hidden role="status">Nessuna sezione trovata</p>
    </nav>
    <div class="cms-user">
        <div><strong><?= $escape(trim($_SESSION['user_name']??'') ?: 'Bisped') ?></strong>
            <span><?= CmsAccess::isAdmin()?'Amministratore':'Commesso' ?></span>
        </div>
        <form method="post" action="/auth/logout">
            <input type="hidden" name="csrf_token" value="<?= $escape($logoutCsrf) ?>">
            <button type="submit" aria-label="Esci dal CMS" title="Esci dal CMS"><?= AdminMenu::icon('exit') ?></button>
        </form>
    </div>
</aside>
<div id="cms-veil" hidden></div>
