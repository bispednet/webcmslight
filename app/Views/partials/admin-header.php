<header class="h-16 border-b border-stroke flex items-center justify-between px-6 bg-bg/70 backdrop-blur-md">
    <div>
        <h1 class="text-lg font-semibold text-acc">Bisped Admin</h1>
        <p class="text-xs text-muted">Gestione contenuti e configurazione sito</p>
    </div>
    <?php if (in_array($_SESSION['user_role']??'', ['admin','commesso'],true)): ?>
        <a class="lg:hidden text-cy text-sm" href="/admin/marketing">Marketing</a>
    <?php endif ?>
    <div class="hidden lg:flex items-center gap-3 text-sm text-muted">
        <span>Accesso attivo</span>
        <span class="h-2 w-2 rounded-full bg-emerald-400 inline-block"></span>
    </div>
</header>
