<?php
use App\Core\View;

View::renderPartial('layouts/admin', [
    'title'           => 'Redazione blog',
    'contentTemplate' => 'admin/ingest-content',
    'contentData'     => [
        'runs' => $runs,
        'log'     => $log     ?? [],
        'sources' => $sources ?? [],
    ],
]);
