<?php

namespace App\Services\Editorial;

use App\Models\EditorialArticleDraft;
use Illuminate\Support\Str;

/**
 * Generates SEO metadata for article drafts.
 */
class SeoPackager
{
    /**
     * Package SEO metadata for a draft.
     */
    public function package(EditorialArticleDraft $draft): void
    {
        $title = $draft->title;
        $content = strip_tags($draft->content_html ?? '');

        // Meta title: natural, not clickbait, 50-60 chars
        $metaTitle = $draft->meta_title;
        if (empty($metaTitle) || strlen($metaTitle) < 20) {
            $metaTitle = Str::limit($title, 60, '');
            $metaTitle .= ' — HomeNestGuide';
        }

        // Meta description: summarize article, 120-160 chars
        $metaDesc = $draft->meta_description;
        if (empty($metaDesc) || strlen($metaDesc) < 50) {
            $firstPara = Str::limit($content, 160, '');
            $metaDesc = $firstPara;
        }

        // Excerpt
        $excerpt = $draft->excerpt;
        if (empty($excerpt)) {
            $excerpt = Str::limit($content, 200);
        }

        // Slug
        $slug = $draft->slug;
        if (empty($slug)) {
            $slug = Str::slug($title) . '-' . Str::random(4);
        }

        // Structured data
        $structuredData = $this->buildStructuredData($draft);

        $draft->update([
            'meta_title' => $metaTitle,
            'meta_description' => $metaDesc,
            'excerpt' => $excerpt,
            'slug' => $slug,
            'structured_data_json' => $structuredData,
        ]);
    }

    protected function buildStructuredData(EditorialArticleDraft $draft): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $draft->meta_title ?? $draft->title,
            'description' => $draft->meta_description ?? $draft->excerpt,
            'dateCreated' => $draft->created_at?->toIso8601String(),
            'dateModified' => $draft->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Organization', 'name' => 'HomeNestGuide'],
            'publisher' => ['@type' => 'Organization', 'name' => 'HomeNestGuide'],
        ];
    }

    /**
     * Generate FAQ JSON-LD from article content.
     */
    public function buildFaqSchema(array $faq): array
    {
        $mainEntity = [];
        foreach ($faq as $item) {
            if (! empty($item['question']) && ! empty($item['answer'])) {
                $mainEntity[] = [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                ];
            }
        }
        return empty($mainEntity) ? [] : [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $mainEntity,
        ];
    }
}
