<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AiSchedule extends Command
{
    protected $signature = 'ai:schedule {blog_key?} {--days=1}';
    protected $description = '[DEPRECATED] Editorial Engine v2 handles scheduling via editorial:pipeline';

    public function handle(): int
    {
        $this->warn('ai:schedule is deprecated. Scheduling is now handled by editorial:pipeline.');
        return self::SUCCESS;
    }
}
