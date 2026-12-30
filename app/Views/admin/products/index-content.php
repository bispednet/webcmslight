<?php
/** @var array $products */
/** @var string|null $notice */
/** @var string|null $error */
/** @var string $csrfToken */
$canEdit = \App\Services\Auth\CmsAccess::isAdmin();
?>

<section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-acc">Prodotti</h1>
        <?php if ($canEdit): ?>
        <a href="/admin/products/create" class="inline-flex items-center px-4 py-2 rounded-md bg-pri text-white text-sm font-medium hover:bg-red-500/80 transition">
            Nuovo prodotto
        </a>
        <?php endif; ?>
    </div>

    <?php if ($notice): ?>
        <div class="card border-emerald-500/40 bg-emerald-500/10 text-emerald-100 text-sm">
            <?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="card border-red-500/40 bg-red-500/10 text-red-100 text-sm">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (isset($paging)) \App\Core\View::renderPartial('admin/partials/paging', $paging); ?>
    <?php if (empty($products)): ?>
        <div class="card text-sm text-muted">
            <p>Prova a cambiare la ricerca o il filtro.</p>
        </div>
    <?php else: ?>
        <div class="card overflow-x-auto">
            <table class="w-full text-sm cms-results">
                <thead class="text-xs uppercase text-muted tracking-wide">
                    <tr>
                        <th class="text-left py-2">Nome</th>
                        <th class="text-left py-2">URL breve</th>
                        <th class="text-left py-2 hidden lg:table-cell">Pagamento</th>
                        <th class="text-left py-2 hidden md:table-cell">Aggiornato</th>
                        <th class="text-left py-2 hidden md:table-cell">Ordine in vetrina</th>
                        <th class="text-right py-2">Azioni</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td class="py-3 font-medium text-acc">
                                <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3 text-muted">
                                <?= htmlspecialchars($product['slug'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3 text-muted hidden lg:table-cell">
                                <?php $method = (string)($product['payment_method'] ?? 'none'); ?>
                                <?php if ($method === 'paypal'): ?>
                                    <span class="inline-flex rounded px-2 py-1 text-xs font-semibold bg-blue-500/10 text-blue-200">PayPal<?= !empty($product['paypal_pay_later_enabled']) ? ' · 3 rate' : '' ?></span>
                                <?php elseif ($method === 'crypto'): ?>
                                    <span class="inline-flex rounded px-2 py-1 text-xs font-semibold bg-emerald-500/10 text-emerald-200">Criptovalute</span>
                                <?php else: ?>
                                    <span class="text-xs text-muted">Preventivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <?= htmlspecialchars($product['updated_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3 text-muted hidden md:table-cell">
                                <?= htmlspecialchars((string)($product['featured_order'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="py-3">
                                <div class="flex flex-wrap items-center justify-end gap-3">
                                    <?php if (empty($product['archived_at'])): ?>
                                        <a class="text-cy hover:underline" href="/admin/marketing?product=<?= (int)$product['id'] ?>">Crea post social</a>
                                    <?php endif; ?>
                                    <?php if ($canEdit): ?>
                                    <a href="/admin/products/edit/<?= urlencode((string)$product['id']) ?>" class="text-cy hover:underline">Modifica</a>
                                    <?php endif; ?>
                                    <?php if (!empty($product['archived_at'])): ?>
                                    <span class="text-muted">Archiviato</span>
                                    <?php elseif ($canEdit): ?>
                                    <form method="post" action="/admin/products/delete/<?= urlencode((string)$product['id']) ?>" onsubmit="return confirm('Archiviare il prodotto e disabilitare il pagamento?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="text-red-400 hover:text-red-300 text-sm">Archivia</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if (isset($paging)) \App\Core\View::renderPartial('admin/partials/paging', $paging+['bottom'=>true]); ?>
</section>
