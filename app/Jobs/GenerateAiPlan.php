<?php

namespace App\Jobs;

use App\Models\AiArticlePlan;
use App\Models\Blog;
use App\Models\Category;
use App\Services\Ai\AiProviderManager;
use App\Services\Ai\PromptBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class GenerateAiPlan implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(
        public int $blogId,
        public int $days = 7,
    ) {}

    public function handle(): void
    {
        $blog = Blog::findOrFail($this->blogId);
        $ai = app(AiProviderManager::class);
        $builder = app(PromptBuilder::class);

        $config = $ai->resolveForBlog($blog, 'planner');
        $config['max_tokens'] = 16384;

        $messages = $builder->buildPlannerPrompt($blog);
        $result = $ai->chatCompletion($config, $messages, $blog, 'planner');
        $data = $ai->extractJson($result['content']);

        if (! $data || empty($data['days'])) {
            $ai->logError($blog, 'AI plan JSON parsing failed', 'Raw: ' . substr($result['content'], 0, 1000));
            return;
        }

        $created = 0;
        foreach ($data['days'] as $day) {
            foreach ($day['articles'] ?? [] as $i => $article) {
                $categoryId = null;
                if (! empty($article['category'])) {
                    $cat = Category::firstOrCreate(
                        ['blog_id' => $blog->id, 'name' => $article['category']],
                        ['slug' => Str::slug($article['category']), 'is_visible' => true]
                    );
                    $categoryId = $cat->id;
                }

                $riskLevel = $article['risk_level'] ?? 'low';
                $status = $riskLevel === 'high' ? 'needs_review' : 'planned';

                AiArticlePlan::create([
                    'blog_id' => $blog->id,
                    'category_id' => $categoryId,
                    'title' => $article['title'] ?? 'Untitled',
                    'primary_keyword' => $article['primary_keyword'] ?? null,
                    'secondary_keywords' => $article['secondary_keywords'] ?? null,
                    'search_intent' => $article['search_intent'] ?? null,
                    'article_type' => $article['article_type'] ?? 'guide',
                    'risk_level' => $riskLevel,
                    'status' => $status,
                    'planned_date' => $day['date'] ?? now()->addDays($created % 7)->toDateString(),
                    'position' => $i,
                ]);
                $created++;
            }
        }

        $ai->logSuccess($blog, "Generated {$created} article plans for {$this->days} days", [
            'tokens' => $result['usage'] ?? [],
        ]);
    }
}
