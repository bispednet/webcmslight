<?php
/** @var string $title */
/** @var string $contentTemplate */
/** @var array $contentData */

use App\Core\View;
use App\Services\Cms\AdminMenu;
use App\Services\Security\Csrf;

$menu = AdminMenu::sections();
$active = explode('/', (string)parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH))[2]??'dashboard';
$section='Bisped';
$label=$title??'Pannello';
foreach ($menu as $group=>$links) {
    if (isset($links[$active])) {
        $section=$group;
        $label=$links[$active];
    }
}
$pageTitle=$label.' | Bisped CMS';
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
    <link rel="stylesheet" href="/assets/css/utilities-admin.css?v=cms-3">
    <?php if ($contentTemplate === 'admin/marketing'): ?>
        <link rel="stylesheet" href="/assets/css/marketing.css?v=3">
        <script defer src="/assets/vendor/qrcode-generator/qrcode.js"></script>
        <script defer src="/assets/js/marketing.js?v=3"></script>
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/admin.css?v=cms-3">
    <script src="/assets/js/admin.js?v=cms-session-2" defer></script>
    <link rel="stylesheet" href="/assets/css/console.css?v=3">
    <link rel="stylesheet" href="/assets/css/media-library.css?v=1">
    <script defer src="/assets/js/console.js?v=3"></script>
</head>
<body class="cms">
    <a class="cms-skip" href="#cms-main">Vai al contenuto</a>
    <?php View::renderPartial('partials/admin-sidebar', compact('menu','active')+['logoutCsrf'=>Csrf::token()]); ?>
    <div class="cms-work">
        <?php View::renderPartial('partials/admin-header',compact('section','label')); ?>
        <main tabindex="-1" id="cms-main" class="cms-main <?= in_array($contentTemplate,['admin/campaign-report','admin/commercial'],true)?'commercial-board':'' ?>">
            <?php View::renderPartial($contentTemplate, $contentData ?? []); ?>
        </main>
    </div>
</body>
</html>
