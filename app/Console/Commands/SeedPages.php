<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Models\Page;
use Illuminate\Console\Command;

class SeedPages extends Command
{
    protected $signature = 'blog:seed-pages {blog_key : Blog key}';

    protected $description = 'Seed required static pages for a blog';

    public function handle(): int
    {
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();

        if (! $blog) {
            $this->error('Blog not found.');

            return self::FAILURE;
        }

        $pages = $this->getPagesForBlog($blog);

        foreach ($pages as $data) {
            Page::firstOrCreate(
                ['blog_id' => $blog->id, 'slug' => $data['slug']],
                [
                    'blog_id' => $blog->id,
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'content_html' => $data['content_html'] ?? $this->placeholderContent($data['title']),
                    'status' => 'published',
                ]
            );
        }

        $count = Page::where('blog_id', $blog->id)->count();
        $this->info("Seeded {$count} pages for '{$blog->name}'.");

        return self::SUCCESS;
    }

    protected function getPagesForBlog(Blog $blog): array
    {
        $pages = [
            ['title' => 'About', 'slug' => 'about'],
            ['title' => 'Contact', 'slug' => 'contact'],
            ['title' => 'Privacy Policy', 'slug' => 'privacy-policy'],
            ['title' => 'Terms of Use', 'slug' => 'terms'],
            ['title' => 'Disclaimer', 'slug' => 'disclaimer'],
            ['title' => 'Cookie Policy', 'slug' => 'cookie-policy'],
            ['title' => 'Editorial Policy', 'slug' => 'editorial-policy'],
        ];

        // HomeNestGuide-specific pages
        if ($blog->blog_key === 'homenestguide') {
            $pages[] = ['title' => 'Home Safety Disclaimer', 'slug' => 'home-safety-disclaimer'];
        }

        return $pages;
    }

    protected function placeholderContent(string $title): string
    {
        return "<h2>{$title}</h2><p>This page is under construction. Content coming soon.</p>";
    }
}
