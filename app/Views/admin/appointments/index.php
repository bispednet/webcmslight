<?php
use App\Core\View;

View::renderPartial('layouts/admin', [
    'title' => $title,
    'contentTemplate' => 'admin/appointments/index-content',
    'contentData' => compact('appointments', 'paging', 'queue', 'canConnect', 'calendarReady', 'notice', 'error', 'csrfToken'),
]);
