<?php
use App\Core\View;
use App\Support\I18n;

$catalog = I18n::localizedUrl('/products', I18n::currentLocale());
foreach ($items as $product): ?>
    <a class="product-item" style="text-decoration:none" href="<?= $catalog ?>/<?= rawurlencode((string)$product['slug']) ?>">
        <?php View::renderPartial('public/partials/product-card', compact('product')); ?>
    </a>
<?php endforeach; ?>
