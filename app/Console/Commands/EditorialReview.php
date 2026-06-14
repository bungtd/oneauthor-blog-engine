<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Models\EditorialArticleDraft;
use App\Models\EditorialTopicCandidate;
use App\Services\Editorial\EditorialQualityGateV2;
use Illuminate\Console\Command;

class EditorialReview extends Command
{
    protected $signature = 'editorial:review {blog_key} {--limit=10}';
    protected $description = 'Run quality gate on existing drafts and show review results';

    public function handle(): int
    {
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();
        if (! $blog) { $this->error('Blog not found.'); return self::FAILURE; }

        $drafts = EditorialArticleDraft::where('blog_id', $blog->id)
            ->whereIn('status', ['draft', 'needs_review'])
            ->with('topic')
            ->limit((int) $this->option('limit'))
            ->get();

        if ($drafts->isEmpty()) {
            $this->info('No drafts to review.');
            return self::SUCCESS;
        }

        $gate = app(EditorialQualityGateV2::class);
        $this->info("Reviewing {$drafts->count()} drafts for {$blog->name}...\n");

        foreach ($drafts as $draft) {
            $topic = $draft->topic;
            if (! $topic) continue;

            $eval = $gate->evaluate($draft, $topic);

            $this->line("  {$draft->title}");
            $this->line("    Score: {$eval['total_score']}/100 | Decision: {$eval['decision']}");

            foreach ($eval['problems'] as $p) {
                $this->warn("    ⚠ {$p}");
            }
            $this->newLine();
        }

        return self::SUCCESS;
    }
}
