<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Models\EditorialArticleDraft;
use Illuminate\Console\Command;

class EditorialPublishReady extends Command
{
    protected $signature = 'editorial:publish-ready {blog_key}';
    protected $description = 'Show drafts ready for human editor review';

    public function handle(): int
    {
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();
        if (! $blog) { $this->error('Blog not found.'); return self::FAILURE; }

        $drafts = EditorialArticleDraft::where('blog_id', $blog->id)
            ->where('status', 'draft')
            ->with('topic')
            ->get();

        if ($drafts->isEmpty()) {
            $this->info('No drafts ready for review.');
            return self::SUCCESS;
        }

        $this->info("Drafts ready for review in {$blog->name}:\n");

        foreach ($drafts as $draft) {
            $sources = count($draft->sources_used_json ?? []);
            $links = count($draft->internal_links_used_json ?? []);
            $hasImage = $draft->cover_image_asset_id ? 'yes' : 'no';

            $this->line("  📝 {$draft->title}");
            $this->line("     Sources: {$sources} | Links: {$links} | Image: {$hasImage}");
            $this->line("     Slug: {$draft->slug}");
            $this->newLine();
        }

        $this->info("Total: {$drafts->count()} drafts ready.");
        return self::SUCCESS;
    }
}
