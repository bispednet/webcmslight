<?php
use App\Core\View;

/** @var array $settings */
/** @var string $csrfToken */
/** @var ?string $success */
/** @var ?string $error */

View::renderPartial('layouts/main', [
    'title' => \App\Services\Contact\PublicForm::text('Diritto di recesso', 'Right of withdrawal'),
    'contentTemplate' => 'public/recesso-content',
    'contentData' => compact('settings', 'csrfToken', 'success', 'error'),
]);
