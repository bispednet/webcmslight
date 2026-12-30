<?php
use App\Core\View;

/** @var array $post */

View::renderPartial('layouts/main', [
    'title' => \App\Support\I18n::currentLocale() === 'en' ? $post['title_en'] : $post['title'],
    'metaDescription' => mb_substr((string)(\App\Support\I18n::currentLocale()==='en' ? $post['snippet_en'] : $post['snippet']),0,155),
    'untranslatedPost' => empty($post['title_en']) || empty($post['content_html_en']),
    'contentTemplate' => 'public/blog-post-content',
    'contentData' => compact('post'),
]);
