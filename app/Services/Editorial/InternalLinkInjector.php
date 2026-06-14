<?php

namespace App\Services\Editorial;

use App\Models\Article;
use App\Models\EditorialArticleDraft;

/**
 * Inserts real internal links into article content.
 * Only links to published articles from the same blog.
 */
class InternalLinkInjector
{
    /**
     * Find internal link candidates and inject into content.
     */
    public function inject(EditorialArticleDraft $draft, int $blogId): array
    {
        $candidates = Article::where('blog_id', $blogId)
            ->where('status', 'published')
            ->with('category')
            ->inRandomOrder()
            ->limit(8)
            ->get(['id', 'title', 'slug', 'category_id']);

        if ($candidates->isEmpty()) return [];

        $content = $draft->content_html ?? '';
        $used = [];

        foreach ($candidates as $a) {
            if (count($used) >= 5) break;

            // Find a natural insertion point (after a paragraph)
            $anchor = $this->pickAnchor($a->title);
            $url = '/' . ($a->category?->slug ?? 'article') . '/' . $a->slug;

            // Only inject if the paragraph doesn't already contain this link
            if (stripos($content, $url) !== false) continue;

            // Insert after first <p> that doesn't already have a link
            if (preg_match('/<p>(?!.*<a\s)[^<]{50,}<\/p>/', $content, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[0][1] + strlen($m[0][0]);
                $injection = "\n<p>Related: <a href=\"{$url}\">{$anchor}</a></p>";
                $content = substr_replace($content, $injection, $pos, 0);
            }

            $used[] = [
                'anchor_text' => $anchor,
                'url' => $url,
                'article_title' => $a->title,
            ];
        }

        $draft->update(['content_html' => $content, 'internal_links_used_json' => $used]);
        return $used;
    }

    protected function pickAnchor(string $title): string
    {
        // Generate natural anchor text
        $patterns = [
            'how to' => fn($t) => strtolower($t),
            'what to' => fn($t) => strtolower($t),
            'why' => fn($t) => strtolower($t),
            'before you' => fn($t) => strtolower($t),
        ];
        foreach ($patterns as $key => $fn) {
            if (stripos($title, $key) !== false) return $fn($title);
        }
        return 'our guide to ' . strtolower($title);
    }
}
