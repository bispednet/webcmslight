<?php
use App\Core\View;
use App\Support\Media;

$siteLogoUrl = $siteLogo ?? '';
$logoutCsrf = $logoutCsrf ?? null;
if ($siteLogoUrl === '') {
    $siteLogoUrl = Media::assetSvg('logo/site-logo.svg');
}
?>
<aside class="w-64 bg-bg2 border-r border-stroke hidden lg:flex flex-col">
    <div class="px-6 py-6 border-b border-stroke">
        <a href="/admin/dashboard" class="flex items-center gap-3 text-xl font-bold text-acc">
            <?php if ($siteLogoUrl !== ''): ?>
                <img src="<?= htmlspecialchars($siteLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Bisped" class="h-7 w-auto">
            <?php else: ?>
                <?php View::renderPartial('partials/logo', ['class' => 'h-7 w-7 text-pri']); ?>
            <?php endif; ?>
            <span>Admin</span>
        </a>
    </div>
    <nav class="flex-1 px-4 py-6 space-y-6 text-sm">
        <div class="space-y-2">
            <p class="text-xs uppercase tracking-wide text-muted/80">Overview</p>
            <a href="/admin/dashboard" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Dashboard</span>
            </a>
            <a href="/admin/commercial" class="block px-3 py-2 rounded-lg hover:bg-glass">Pratiche commerciali</a>
            <?php if (in_array($_SESSION['user_role'] ?? '', ['admin', 'commesso'], true)): ?>
                <a href="/admin/marketing" class="block px-3 py-2 rounded-lg hover:bg-glass">Marketing e social</a>
            <?php endif; ?>
            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                <a href="/admin/knowledge" class="block px-3 py-2 rounded-lg hover:bg-glass">Fonti AI e offerte</a>
            <?php endif; ?>
        </div>

        <div class="space-y-2">
            <p class="text-xs uppercase tracking-wide text-muted/80">Product Stack</p>
            <a href="/admin/products" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Products</span>
            </a>
            <a href="/admin/payments" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Pagamenti</span>
            </a>
            <a href="/admin/agents" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Agents</span>
            </a>
            <a href="/admin/roadmap" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Roadmap</span>
            </a>
            <a href="/admin/case-studies" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Case Studies</span>
            </a>
            <a href="/admin/partners" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Partners</span>
            </a>
        </div>

        <div class="space-y-2">
            <p class="text-xs uppercase tracking-wide text-muted/80">Company &amp; Trust</p>
            <a href="/admin/team" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Team</span>
            </a>
            <a href="/admin/social-proof" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Social Proof</span>
            </a>
            <a href="/admin/transparency" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Transparency</span>
            </a>
            <a href="/admin/press" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Press Assets</span>
            </a>
            <a href="/admin/faq" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">FAQ</span>
            </a>
            <a href="/admin/legal" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Legal</span>
            </a>
        </div>

        <div class="space-y-2">
            <p class="text-xs uppercase tracking-wide text-muted/80">Content &amp; Media</p>
            <a href="/admin/posts" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Posts</span>
            </a>
            <a href="/admin/media" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Media Library</span>
            </a>
            <a href="/admin/messages" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Messaggi contatto</span>
            </a>
            <a href="/admin/appointments" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Appuntamenti</span>
            </a>
            <a href="/admin/ai-concierge" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">AI Concierge</span>
            </a>
        </div>

        <div class="space-y-2">
            <p class="text-xs uppercase tracking-wide text-muted/80">Auto-Update</p>
            <a href="/admin/ingest" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Catalogo &amp; News</span>
            </a>
        </div>

        <div class="space-y-2">
            <p class="text-xs uppercase tracking-wide text-muted/80">Configuration</p>
            <a href="/admin/navigation" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Navigation</span>
            </a>
            <a href="/admin/settings" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Settings</span>
            </a>
        </div>

        <div class="space-y-2">
            <p class="text-xs uppercase tracking-wide text-muted/80">Quick Links</p>
            <a href="/" target="_blank" rel="noopener" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-glass transition">
                <span class="text-muted">Open Site Preview</span>
            </a>
        </div>
    </nav>
    <div class="px-4 py-6 border-t border-stroke">
        <form method="post" action="/auth/logout">
            <?php if (!empty($logoutCsrf)): ?>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$logoutCsrf, ENT_QUOTES, 'UTF-8'); ?>">
            <?php endif; ?>
            <button type="submit" class="w-full bg-pri text-white font-semibold py-2 rounded-md hover:bg-pri-700 transition">
                Logout
            </button>
        </form>
    </div>
</aside>
