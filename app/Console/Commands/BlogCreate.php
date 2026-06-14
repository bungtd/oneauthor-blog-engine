<?php

namespace App\Console\Commands;

use App\Models\Blog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BlogCreate extends Command
{
    protected $signature = 'blog:create
                            {blog_key : Unique blog key (e.g., homenestguide)}
                            {--name= : Blog display name}
                            {--domain= : Blog domain}
                            {--theme=default : Theme key}
                            {--language=en : Language code}
                            {--timezone=UTC : Timezone}
                            {--country= : Country target code}';

    protected $description = 'Create a new blog with all default scaffolding';

    public function handle(): int
    {
        $blogKey = $this->argument('blog_key');

        if (Blog::where('blog_key', $blogKey)->exists()) {
            $this->error("Blog with key '{$blogKey}' already exists.");

            return self::FAILURE;
        }

        $name = $this->option('name') ?: ucfirst($blogKey);
        $domain = $this->option('domain');
        $theme = $this->option('theme') ?: 'default';
        $language = $this->option('language') ?: 'en';
        $timezone = $this->option('timezone') ?: 'UTC';

        $this->info("Creating blog: {$name} (key: {$blogKey})");

        $blog = DB::transaction(function () use ($blogKey, $name, $domain, $theme, $language, $timezone) {
            $blog = Blog::create([
                'blog_key' => $blogKey,
                'name' => $name,
                'domain' => $domain,
                'language' => $language,
                'timezone' => $timezone,
                'theme_key' => $theme,
                'status' => 'active',
            ]);

            // Create default SEO settings
            $blog->seoSettings()->create([
                'site_title' => $name,
                'site_description' => "Welcome to {$name}",
                'author_name' => 'Editor',
            ]);

            // Create default settings
            $blog->settings()->createMany([
                ['key' => 'adsense_approval_mode', 'value_json' => json_encode(true)],
                ['key' => 'interstitial_enabled', 'value_json' => json_encode(false)],
                ['key' => 'comments_moderation', 'value_json' => json_encode('auto')],
                ['key' => 'daily_digest_enabled', 'value_json' => json_encode(true)],
                ['key' => 'weekly_digest_enabled', 'value_json' => json_encode(false)],
                ['key' => 'push_enabled', 'value_json' => json_encode(false)],
                ['key' => 'max_push_per_day', 'value_json' => json_encode(3)],
            ]);

            return $blog;
        });

        $this->info("Blog '{$name}' created successfully (ID: {$blog->id}).");
        $this->info('');
        $this->info('Next steps:');
        $this->info("  php artisan blog:seed-categories {$blogKey}");
        $this->info("  php artisan blog:seed-pages {$blogKey}");
        $this->info("  php artisan ads:seed {$blogKey}");

        return self::SUCCESS;
    }
}
