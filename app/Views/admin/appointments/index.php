<?php
use App\Core\View;

View::renderPartial('layouts/admin', [
    'title' => $title,
    'contentTemplate' => 'admin/appointments/index-content',
    'contentData' => compact('appointments', 'queue', 'calendarReady', 'notice', 'error', 'csrfToken'),
]);
