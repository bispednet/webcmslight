<?php
/** Local artwork only. Custom brands without approved artwork use their name. */
$markSlug = (string)($slug ?? '');
$label = htmlspecialchars((string)($name ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$artwork = '';
if (preg_match('/\A[a-z0-9-]{1,40}\z/', $markSlug)) {
    foreach (['svg','png','webp'] as $format) {
        $path = '/assets/brands/'.$markSlug.'.'.$format;
        if (is_file(BASE_PATH.'/public'.$path)) {
            $artwork = $path;
            break;
        }
    }
}
?>
<?php if ($artwork): ?>
    <img class="provider-mark" src="<?= $artwork ?>" width="120" height="48" alt="<?= $label ?>" decoding="async">
<?php else: ?>
    <span class="provider-name"><?= $label ?></span>
<?php endif ?>
