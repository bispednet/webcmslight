<?php
/** @var string $title */
/** @var string $contentTemplate */
/** @var array $contentData */

use App\Core\View;
use App\Services\Cms\ContentRepository;
use App\Services\Security\Csrf;
use App\Support\Media;

$pageTitle = isset($title) ? $title . ' | Bisped Admin' : 'Admin | Bisped';

$repository = new ContentRepository();
$settings = $repository->getSettings();
$adminSiteLogo = Media::siteLogoUrl($settings['site_logo'] ?? '');
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="/media/bisped/bisped_logo_square.png">
    <link rel="apple-touch-icon" href="/media/bisped/bisped_logo_square.png">
    <link rel="stylesheet" href="/assets/fonts/admin.css?v=1">
    <link rel="stylesheet" href="/assets/css/utilities-admin.css?v=frontend-2">
    <link rel="stylesheet" href="/assets/css/admin.css">
    <script src="/assets/js/admin.js?v=legacy-safe" defer></script>
</head>
<body class="bg-bg text-txt min-h-screen flex">
    <?php View::renderPartial('partials/admin-sidebar', [
        'siteLogo' => $adminSiteLogo,
        'logoutCsrf' => Csrf::token(),
    ]); ?>
    <div class="flex-1 min-h-screen flex flex-col">
        <?php View::renderPartial('partials/admin-header'); ?>
        <main class="flex-1 p-8">
            <?php View::renderPartial($contentTemplate, $contentData ?? []); ?>
        </main>
    </div>
</body>
</html>
