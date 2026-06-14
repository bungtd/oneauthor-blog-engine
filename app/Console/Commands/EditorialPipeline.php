<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Blog;
use App\Models\Category;
use App\Models\EditorialArticleDraft;
use App\Models\EditorialImageAsset;
use App\Models\EditorialPipelineLog;
use App\Models\EditorialResearchSource;
use App\Models\EditorialTopicCandidate;
use App\Services\Ai\AiProviderManager;
use App\Services\Ai\PromptBuilder;
use App\Services\Editorial\ArticleBriefBuilder;
use App\Services\Editorial\EditorialQualityGateV2;
use App\Services\Editorial\ImageProviderManager;
use App\Services\Editorial\InternalLinkInjector;
use App\Services\Editorial\ResearchProviderManager;
use App\Services\Editorial\SeoPackager;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class EditorialPipeline extends Command
{
    protected $signature = 'editorial:pipeline {blog_key} {--days=7} {--limit=5} {--mode=draft}';
    protected $description = 'Full editorial pipeline: discover → research → draft → quality → review';

    public function handle(): int
    {
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();
        if (! $blog) { $this->error('Blog not found.'); return self::FAILURE; }
        if (! $blog->aiSettings) { $this->error('No AI settings.'); return self::FAILURE; }

        $limit = (int) $this->option('limit');
        $mode = $this->option('mode');
        $stats = ['discovered' => 0, 'researched' => 0, 'drafted' => 0, 'needs_review' => 0, 'failed' => 0];

        $this->info("Editorial Pipeline: {$blog->name}");

        // Step 1: Discover if needed
        $candidates = EditorialTopicCandidate::where('blog_id', $blog->id)
            ->whereIn('status', ['candidate', 'approved', 'in_research', 'ready_to_draft'])
            ->orderBy('usefulness_score', 'desc')
            ->limit($limit)
            ->get();

        if ($candidates->isEmpty()) {
            $this->call('editorial:discover', ['blog_key' => $blog->blog_key, '--limit' => $limit]);
            $candidates = EditorialTopicCandidate::where('blog_id', $blog->id)
                ->where('status', 'candidate')->orderBy('usefulness_score', 'desc')->limit($limit)->get();
        }
        $stats['discovered'] = $candidates->count();
        $this->info("{$stats['discovered']} topic candidates");

        $bar = $this->output->createProgressBar($candidates->count());
        $bar->start();

        foreach ($candidates as $topic) {
            try {
                // Step 2: Research
                $topic->update(['status' => 'in_research']);
                $research = app(ResearchProviderManager::class);
                $results = $research->search($topic->title . ' ' . ($topic->primary_keyword ?? ''), 3);

                foreach ($results as $r) {
                    EditorialResearchSource::create([
                        'blog_id' => $blog->id, 'topic_candidate_id' => $topic->id,
                        'title' => $r['title'], 'url' => $r['url'], 'domain' => $r['domain'],
                        'source_type' => $r['source_type'], 'credibility_score' => $r['credibility_score'],
                        'key_facts_json' => ['snippet' => $r['snippet']],
                        'fetched_at' => now(),
                    ]);
                }
                $this->logStep($blog, $topic, 'research', 'info', count($results) . ' sources found');

                // Step 3: Build article brief + draft
                $topic->update(['status' => 'ready_to_draft']);
                $briefBuilder = app(ArticleBriefBuilder::class);
                $brief = $briefBuilder->build($topic);

                $ai = app(AiProviderManager::class);
                $builder = app(PromptBuilder::class);
                $config = $ai->resolveForBlog($blog, 'writer');
                $sourceBrief = $research->buildSourceBrief($results);
                $internalLinkCandidates = $this->buildInternalLinks($blog);

                $planBrief = [
                    'title' => $topic->title,
                    'primary_keyword' => $topic->primary_keyword ?? '',
                    'search_intent' => $topic->search_intent ?? '',
                    'article_type' => $brief['article_shape'] ?? 'guide',
                    'risk_level' => $topic->risk_level,
                    'category' => $topic->category?->name ?? '',
                    'value_add' => implode('; ', $brief['value_add_requirements'] ?? []),
                ];

                $messages = $builder->buildWriterPrompt($blog, $planBrief, $sourceBrief, $internalLinkCandidates);
                $result = $ai->chatCompletion($config, $messages, $blog, 'writer');
                $content = $ai->extractJson($result['content']);

                if (! $content || empty($content['title'])) {
                    $topic->update(['status' => 'failed', 'rejection_reason' => 'AI returned invalid content']);
                    $stats['failed']++;
                    $bar->advance(); continue;
                }

                $categoryId = $topic->category_id ?? Category::where('blog_id', $blog->id)->first()?->id;
                $draft = EditorialArticleDraft::create([
                    'blog_id' => $blog->id, 'topic_candidate_id' => $topic->id,
                    'title' => $content['title'],
                    'slug' => Str::slug($content['title']) . '-' . Str::random(4),
                    'excerpt' => $content['excerpt'] ?? $content['meta_description'] ?? '',
                    'content_html' => $content['content_html'] ?? '',
                    'meta_title' => $content['meta_title'] ?? null,
                    'meta_description' => $content['meta_description'] ?? null,
                    'category_id' => $categoryId,
                    'tags_json' => $topic->tags_json,
                    'sources_used_json' => $content['sources_used'] ?? [],
                    'internal_links_used_json' => $content['internal_links_used'] ?? [],
                    'status' => 'draft',
                ]);

                // Internal link injection
                try {
                    $linkInjector = app(InternalLinkInjector::class);
                    $linkInjector->inject($draft, $blog->id);
                } catch (\Throwable) {}

                // Image search
                try {
                    $imgProvider = app(ImageProviderManager::class);
                    $images = $imgProvider->search($topic->title, 1);
                    if (! empty($images)) {
                        $asset = $imgProvider->saveAsset($blog->id, $topic->id, $images[0], 'cover');
                        $draft->update(['cover_image_asset_id' => $asset->id]);
                    }
                } catch (\Throwable) {}

                // SEO packaging
                try {
                    $seo = app(SeoPackager::class);
                    $seo->package($draft);
                } catch (\Throwable) {}

                // Step 4: Quality check
                $gate = app(EditorialQualityGateV2::class);
                $eval = $gate->evaluate($draft, $topic);

                if ($eval['decision'] === 'ready_for_review' && $mode === 'draft') {
                    // Create actual Article model for admin review
                    $authorId = \App\Models\BlogUserRole::where('blog_id', $blog->id)->whereIn('role', ['blog_admin', 'super_admin'])->first()?->user_id ?? 1;
                    $article = Article::create([
                        'blog_id' => $blog->id, 'author_id' => $authorId, 'category_id' => $categoryId,
                        'title' => $draft->title, 'slug' => $draft->slug,
                        'excerpt' => $draft->excerpt, 'content_html' => $draft->content_html,
                        'status' => 'draft', 'meta_title' => $draft->meta_title,
                        'meta_description' => $draft->meta_description,
                    ]);
                    $draft->update(['article_id' => $article->id, 'status' => 'draft']);
                    $topic->update(['status' => 'drafted']);
                    $stats['drafted']++;
                } elseif (str_contains($eval['decision'], 'review')) {
                    $topic->update(['status' => 'needs_review', 'rejection_reason' => implode('; ', $eval['problems'])]);
                    $draft->update(['status' => 'needs_review']);
                    $stats['needs_review']++;
                } else {
                    $topic->update(['status' => 'rejected', 'rejection_reason' => implode('; ', $eval['problems'])]);
                    $stats['failed']++;
                }

                $this->logStep($blog, $topic, 'quality', 'info', "Score: {$eval['total_score']}, Decision: {$eval['decision']}");
            } catch (\Throwable $e) {
                $topic->update(['status' => 'failed', 'rejection_reason' => $e->getMessage()]);
                $stats['failed']++;
                $this->logStep($blog, $topic, 'error', 'error', $e->getMessage());
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->table(['Metric', 'Count'], [
            ['Discovered', $stats['discovered']], ['Drafted', $stats['drafted']],
            ['Needs Review', $stats['needs_review']], ['Failed', $stats['failed']],
        ]);
        return self::SUCCESS;
    }

    protected function buildInternalLinks(Blog $blog): string
    {
        $articles = Article::where('blog_id', $blog->id)->where('status', 'published')->with('category')->inRandomOrder()->limit(8)->get();
        if ($articles->isEmpty()) return '';
        $links = '';
        foreach ($articles as $a) {
            $links .= "- {$a->title} | /{$a->category?->slug}/{$a->slug} | {$a->category?->name}\n";
        }
        return trim($links);
    }

    protected function logStep($blog, $topic, string $step, string $level, string $message): void
    {
        EditorialPipelineLog::create([
            'blog_id' => $blog->id, 'topic_candidate_id' => $topic->id,
            'step' => $step, 'level' => $level, 'message' => $message,
        ]);
    }
}
