<?php
use App\Core\View;

/** @var string $title */
/** @var array $dashboard */
View::renderPartial('layouts/admin', [
    'title' => $title,
    'contentTemplate' => 'admin/dashboard-content',
    'contentData' => $dashboard,
]);
