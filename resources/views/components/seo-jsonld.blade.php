@php
$articleUrl = route('article.show', [$article->category->slug, $article->slug]);
$homeUrl = route('home');
$categoryUrl = route('category.show', $article->category->slug);
$authorName = $blog->seoSettings->author_name ?? $article->author->name ?? 'Editor';
$orgName = $blog->seoSettings->organization_name ?? $blog->name;
$description = $article->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($article->excerpt ?? $article->content_html), 160);
$datePublished = optional($article->published_at)->toIso8601String();
$dateModified = optional($article->updated_content_at ?? $article->published_at)->toIso8601String();

$jsonld = [];

// 1. BreadcrumbList
$jsonld[] = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $homeUrl],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $article->category->name, 'item' => $categoryUrl],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $article->title, 'item' => $articleUrl],
    ],
];

// 2. BlogPosting
$blogPosting = [
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => $article->title,
    'description' => $description,
    'url' => $articleUrl,
    'datePublished' => $datePublished,
    'dateModified' => $dateModified,
    'author' => ['@type' => 'Person', 'name' => $authorName],
    'publisher' => ['@type' => 'Organization', 'name' => $orgName],
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $articleUrl],
];

if ($article->featuredMedia) {
    $blogPosting['image'] = [
        '@type' => 'ImageObject',
        'url' => $article->featuredMedia->url,
        'caption' => $article->image_caption ?? $article->title,
    ];
}

if ($article->content_html) {
    $blogPosting['articleBody'] = \Illuminate\Support\Str::limit(strip_tags($article->content_html), 4000);
}

$jsonld[] = $blogPosting;

// 3. FAQPage schema (if article has faq_json)
if ($article->faq_json) {
    $faqs = json_decode($article->faq_json, true);
    if (is_array($faqs) && count($faqs) > 0) {
        $mainEntity = [];
        foreach ($faqs as $faq) {
            $mainEntity[] = [
                '@type' => 'Question',
                'name' => $faq['question'] ?? '',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags($faq['answer'] ?? ''),
                ],
            ];
        }
        $jsonld[] = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $mainEntity,
        ];
    }
}
@endphp

<script type="application/ld+json">
{!! json_encode($jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
