<?php
use App\Core\View;
use App\Services\Cms\EditorialCover;
use App\Services\Cms\EditorialEvidence;
use App\Support\I18n;

/** @var array $post */

$english = I18n::currentLocale() === 'en';
$title = html_entity_decode((string)($english ? $post['title_en'] : $post['title']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$snippet = html_entity_decode(EditorialEvidence::lead($post, $english), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$cover = trim((string)($post['image_url'] ?? ''));
$localCover = (new EditorialCover(BASE_PATH . '/public'))->available($cover);

View::renderPartial('layouts/main', [
    'title' => $title,
    'metaDescription' => EditorialEvidence::excerpt($snippet, 155),
    'isBlogArticle' => true,
    'articleImage' => $localCover ? $cover : null,
    'seoSocialTitle' => $title,
    'seoSocialDescription' => $snippet,
    'untranslatedPost' => empty($post['title_en']) || empty($post['content_html_en']),
    'contentTemplate' => 'public/blog-post-content',
    'contentData' => compact('post'),
]);
