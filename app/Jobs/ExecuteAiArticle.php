<?php

namespace App\Jobs;

use App\Models\AiArticlePlan;
use App\Models\AiSourceCard;
use App\Models\Article;
use App\Models\Blog;
use App\Models\Category;
use App\Models\Media;
use App\Services\Ai\AiProviderManager;
use App\Services\Ai\ImageSearchService;
use App\Services\Ai\PromptBuilder;
use App\Services\Ai\QualityGate;
use App\Services\Ai\WebSearchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class ExecuteAiArticle implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(
        public int $blogId,
        public int $planId,
    ) {}

    public function handle(): void
    {
        $blog = Blog::findOrFail($this->blogId);
        $plan = AiArticlePlan::findOrFail($this->planId);
        $ai = app(AiProviderManager::class);
        $builder = app(PromptBuilder::class);
        $quality = app(QualityGate::class);
        $webSearch = app(WebSearchService::class);
        $imageSearch = app(ImageSearchService::class);

        try {
            // Phase 1: Research
            $plan->update(['status' => 'researching']);
            $sourceBrief = $this->buildSourceBrief($plan, $webSearch, $blog);
            $internalLinks = $this->buildInternalLinks($plan, $blog);

            // Phase 2: Write
            $plan->update(['status' => 'writing']);
            $config = $ai->resolveForBlog($blog, 'writer');
            $messages = $builder->buildWriterPrompt($blog, $plan->toArray(), $sourceBrief, $internalLinks);
            $result = $ai->chatCompletion($config, $messages, $blog, 'writer');
            $content = $ai->extractJson($result['content']);

            if (! $content || empty($content['title'])) {
                $plan->update(['status' => 'failed']);
                $ai->logError($blog, 'AI article JSON parsing failed', 'Raw: ' . substr($result['content'] ?? '', 0, 1000));
                return;
            }

            // Phase 3: Find image
            $featuredMediaId = $this->findAndSaveImage($plan, $content, $imageSearch, $blog);

            // Phase 4: Inject external links into content
            $content['content_html'] = $this->injectExternalLinks($content['content_html'] ?? '', $sourceBrief, $content['sources_used'] ?? []);

            // Phase 5: Quality check
            $plan->update(['status' => 'quality_checked']);
            $check = $quality->evaluateRuleBased($blog, $plan, $content);
            $score = $check->total_score;
            $decision = $check->decision;

            // Phase 6: Create article
            $status = match ($decision) {
                'auto_schedule' => $blog->aiSettings?->auto_schedule_enabled ? 'published' : 'draft',
                'needs_review' => 'draft',
                default => null,
            };

            if ($status) {
                $categoryId = $plan->category_id ?? Category::where('blog_id', $blog->id)->first()?->id;
                $authorId = \App\Models\BlogUserRole::where('blog_id', $blog->id)
                    ->whereIn('role', ['blog_admin', 'super_admin'])
                    ->first()?->user_id ?? 1;

                $article = Article::create([
                    'blog_id' => $blog->id,
                    'author_id' => $authorId,
                    'category_id' => $categoryId,
                    'title' => $content['title'],
                    'slug' => Str::slug($content['title']) . '-' . Str::random(4),
                    'excerpt' => $content['excerpt'] ?? $content['meta_description'] ?? '',
                    'content_html' => $content['content_html'] ?? '',
                    'status' => $status,
                    'meta_title' => $content['meta_title'] ?? null,
                    'meta_description' => $content['meta_description'] ?? null,
                    'faq_json' => ! empty($content['faq']) ? json_encode($content['faq']) : null,
                    'sources_json' => ! empty($content['sources_used']) ? json_encode($content['sources_used']) : null,
                    'featured_media_id' => $featuredMediaId,
                    'published_at' => $status === 'published' ? now() : null,
                ]);

                $plan->update([
                    'status' => $status === 'published' ? 'published' : 'drafted',
                    'article_id' => $article->id,
                    'quality_score' => $score,
                ]);
            } else {
                $plan->update(['status' => 'rejected', 'quality_score' => $score]);
            }

            $ai->logSuccess($blog, "Article generated: {$content['title']}", [
                'decision' => $decision,
                'score' => $score,
                'sources' => count($content['sources_used'] ?? []),
                'image' => $featuredMediaId ? 'yes' : 'no',
            ]);
        } catch (\Throwable $e) {
            $plan->update(['status' => 'failed']);
            $ai->logError($blog, 'Article generation failed', $e->getMessage());
        }
    }

    /**
     * Build source brief by searching the web.
     */
    protected function buildSourceBrief(AiArticlePlan $plan, WebSearchService $webSearch, Blog $blog): string
    {
        $maxSources = $blog->aiSettings?->max_sources_per_article ?? 3;

        try {
            $query = $plan->title . ' ' . ($plan->primary_keyword ?? '');
            $brief = $webSearch->buildSourceBrief($query, $maxSources);

            // Save source cards
            $results = $webSearch->search($query, $maxSources);
            foreach ($results as $r) {
                AiSourceCard::create([
                    'blog_id' => $blog->id,
                    'article_plan_id' => $plan->id,
                    'title' => $r['title'],
                    'url' => $r['url'],
                    'snippet' => $r['snippet'] ?? '',
                    'domain' => $r['domain'] ?? '',
                    'credibility' => $r['credibility'] ?? 'unknown',
                ]);
            }

            return $brief;
        } catch (\Throwable $e) {
            // Web search unavailable — fall back to AI knowledge
            return "Web search unavailable. Use your training knowledge for factual claims. Do not invent numbers or statistics. Mark any uncertain claims clearly.";
        }
    }

    /**
     * Build internal link candidates from existing published articles.
     */
    protected function buildInternalLinks(AiArticlePlan $plan, Blog $blog): string
    {
        $articleCount = Article::where('blog_id', $blog->id)->where('status', 'published')->count();

        // Only require internal links if enough articles exist
        $minArticles = config('ai.internal_links.min_articles', 5);
        if ($articleCount < $minArticles) return '';

        $candidates = Article::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->where('id', '!=', $plan->article_id)
            ->with('category')
            ->inRandomOrder()
            ->limit(8)
            ->get(['id', 'title', 'slug', 'category_id']);

        if ($candidates->isEmpty()) return '';

        $links = '';
        foreach ($candidates as $c) {
            $links .= "- {$c->title} | URL: /{$c->category?->slug}/{$c->slug} | Category: {$c->category?->name}\n";
        }

        return trim($links);
    }

    /**
     * Find and save a relevant image for the article.
     */
    protected function findAndSaveImage(AiArticlePlan $plan, array $content, ImageSearchService $imageSearch, Blog $blog): ?int
    {
        try {
            $imageQuery = $content['image_query'] ?? $imageSearch->buildImageQuery($plan->title, $plan->category?->name ?? '');
            $images = $imageSearch->search($imageQuery, 1);

            if (empty($images)) return null;

            $img = $images[0];
            $media = Media::create([
                'blog_id' => $blog->id,
                'disk' => 'public',
                'path' => 'ai-images/' . Str::random(16) . '.jpg',
                'url' => $img['url'],
                'alt_text' => $img['alt_text'] ?? $content['image_alt_text'] ?? $plan->title,
                'caption' => $content['image_caption'] ?? null,
                'source_url' => $img['source_url'] ?? '',
                'creator_name' => $img['credit'] ?? null,
                'license_note' => 'AI-assisted image search',
                'mime_type' => 'image/jpeg',
                'original_filename' => Str::slug($plan->title) . '.jpg',
            ]);

            return $media->id;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Inject external source links into article content as natural references.
     */
    protected function injectExternalLinks(string $html, string $sourceBrief, array $sourcesUsed): string
    {
        if (empty($sourcesUsed)) return $html;

        // Add a Sources section at the end if not present
        if (stripos($html, '<h2') === false && stripos($html, 'Sources') === false && stripos($html, 'source') === false) {
            $sourceSection = "\n<h2>Sources</h2>\n<ol>";
            foreach ($sourcesUsed as $s) {
                $title = $s['title'] ?? '';
                $url = $s['url'] ?? '';
                $supports = $s['supports'] ?? '';
                if ($url) {
                    $sourceSection .= "\n<li><a href=\"{$url}\" target=\"_blank\" rel=\"noopener\">{$title}</a>" . ($supports ? " — {$supports}" : '') . "</li>";
                }
            }
            $sourceSection .= "\n</ol>";
            $html .= $sourceSection;
        }

        return $html;
    }
}
