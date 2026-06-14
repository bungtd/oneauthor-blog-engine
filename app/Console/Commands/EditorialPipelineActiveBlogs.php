<?php

namespace App\Console\Commands;

use App\Models\Blog;
use Illuminate\Console\Command;

class EditorialPipelineActiveBlogs extends Command
{
    protected $signature = 'editorial:pipeline-active-blogs {--limit=3 : Max articles per blog} {--mode=draft : draft or schedule}';
    protected $description = 'Run editorial pipeline for all active blogs with AI enabled';

    public function handle(): int
    {
        $blogs = Blog::where('status', 'active')->get();
        $stats = ['processed' => 0, 'skipped' => 0, 'success' => 0, 'failed' => 0];

        foreach ($blogs as $blog) {
            $settings = $blog->aiSettings;
            if (! $settings || ! $settings->auto_schedule_enabled) {
                $this->warn("Skipping {$blog->name}: AI not enabled.");
                $stats['skipped']++;
                continue;
            }

            $provider = $settings->defaultProvider;
            if (! $provider || ! $provider->getDecryptedApiKey()) {
                $this->warn("Skipping {$blog->name}: no API key.");
                $stats['skipped']++;
                continue;
            }

            $this->info("Pipeline: {$blog->name}...");
            $stats['processed']++;

            $exitCode = $this->call('editorial:pipeline', [
                'blog_key' => $blog->blog_key,
                '--limit' => $this->option('limit'),
                '--mode' => $this->option('mode'),
            ]);

            $exitCode === 0 ? $stats['success']++ : $stats['failed']++;
        }

        $this->info("Done. {$stats['processed']} processed, {$stats['success']} ok, {$stats['failed']} failed, {$stats['skipped']} skipped.");
        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
