<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AiPipelineActiveBlogs extends Command
{
    protected $signature = 'ai:pipeline-active-blogs {--limit=5} {--mode=draft}';
    protected $description = '[DEPRECATED] Use editorial:pipeline-active-blogs instead';

    public function handle(): int
    {
        $this->warn('ai:pipeline-active-blogs is deprecated. Use editorial:pipeline-active-blogs instead.');
        return self::SUCCESS;
    }
}
