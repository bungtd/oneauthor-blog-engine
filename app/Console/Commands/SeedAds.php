<?php

namespace App\Console\Commands;

use App\Models\AdSpace;
use App\Models\Blog;
use Illuminate\Console\Command;

class SeedAds extends Command
{
    protected $signature = 'ads:seed {blog_key : Blog key}';

    protected $description = 'Seed default ad placements for a blog';

    public function handle(): int
    {
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();

        if (! $blog) {
            $this->error('Blog not found.');

            return self::FAILURE;
        }

        $placements = $this->getPlacements();

        foreach ($placements as $data) {
            AdSpace::firstOrCreate(
                ['blog_id' => $blog->id, 'placement_key' => $data['placement_key']],
                [
                    'blog_id' => $blog->id,
                    'page_type' => $data['page_type'],
                    'placement_key' => $data['placement_key'],
                    'label' => $data['label'],
                    'description' => $data['description'] ?? null,
                    'is_active' => true,
                ]
            );
        }

        $count = AdSpace::where('blog_id', $blog->id)->count();
        $this->info("Seeded {$count} ad placements for '{$blog->name}'.");

        return self::SUCCESS;
    }

    protected function getPlacements(): array
    {
        return [
            // Homepage
            ['page_type' => 'homepage', 'placement_key' => 'homepage_top', 'label' => 'Homepage Top'],
            ['page_type' => 'homepage', 'placement_key' => 'homepage_middle', 'label' => 'Homepage Middle'],
            ['page_type' => 'homepage', 'placement_key' => 'homepage_bottom', 'label' => 'Homepage Bottom'],

            // Category
            ['page_type' => 'category', 'placement_key' => 'category_top', 'label' => 'Category Top'],
            ['page_type' => 'category', 'placement_key' => 'category_after_5_posts', 'label' => 'Category After 5 Posts'],
            ['page_type' => 'category', 'placement_key' => 'category_bottom', 'label' => 'Category Bottom'],

            // Article
            ['page_type' => 'article', 'placement_key' => 'article_after_featured_image', 'label' => 'Article After Featured Image'],
            ['page_type' => 'article', 'placement_key' => 'article_after_intro', 'label' => 'Article After Intro'],
            ['page_type' => 'article', 'placement_key' => 'article_mid_content_1', 'label' => 'Article Mid Content 1'],
            ['page_type' => 'article', 'placement_key' => 'article_mid_content_2', 'label' => 'Article Mid Content 2'],
            ['page_type' => 'article', 'placement_key' => 'article_before_comments', 'label' => 'Article Before Comments'],
            ['page_type' => 'article', 'placement_key' => 'article_bottom', 'label' => 'Article Bottom'],

            // Search
            ['page_type' => 'search', 'placement_key' => 'search_top', 'label' => 'Search Top'],
            ['page_type' => 'search', 'placement_key' => 'search_after_results', 'label' => 'Search After Results'],
            ['page_type' => 'search', 'placement_key' => 'search_bottom', 'label' => 'Search Bottom'],

            // Static pages
            ['page_type' => 'static_page', 'placement_key' => 'static_page_top', 'label' => 'Static Page Top'],
            ['page_type' => 'static_page', 'placement_key' => 'static_page_bottom', 'label' => 'Static Page Bottom'],
        ];
    }
}
