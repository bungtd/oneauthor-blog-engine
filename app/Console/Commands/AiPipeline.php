<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AiPipeline extends Command
{
    protected $signature = 'ai:pipeline {blog_key?} {--days=7} {--limit=5} {--mode=draft}';
    protected $description = '[DEPRECATED] Use editorial:pipeline instead';

    public function handle(): int
    {
        $this->warn('ai:pipeline is deprecated. Use editorial:pipeline instead.');
        return self::SUCCESS;
    }
}
