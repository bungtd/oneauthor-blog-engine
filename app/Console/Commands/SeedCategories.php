<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Models\Category;
use Illuminate\Console\Command;

class SeedCategories extends Command
{
    protected $signature = 'blog:seed-categories {blog_key : Blog key}';

    protected $description = 'Seed default categories for a blog';

    public function handle(): int
    {
        $blog = Blog::where('blog_key', $this->argument('blog_key'))->first();

        if (! $blog) {
            $this->error('Blog not found.');

            return self::FAILURE;
        }

        $defaultCategories = $this->getCategoriesForBlog($blog->blog_key);

        foreach ($defaultCategories as $data) {
            Category::firstOrCreate(
                ['blog_id' => $blog->id, 'slug' => $data['slug']],
                [
                    'blog_id' => $blog->id,
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'] ?? null,
                    'color' => $data['color'] ?? null,
                    'sort_order' => $data['sort_order'] ?? 0,
                    'is_visible' => true,
                ]
            );
        }

        $count = Category::where('blog_id', $blog->id)->count();
        $this->info("Seeded {$count} categories for '{$blog->name}'.");

        return self::SUCCESS;
    }

    protected function getCategoriesForBlog(string $blogKey): array
    {
        // Default categories for HomeNestGuide
        if ($blogKey === 'homenestguide') {
            return [
                ['name' => 'Home Maintenance', 'slug' => 'home-maintenance', 'description' => 'Essential home maintenance guides and tips', 'color' => '#6F8F72', 'sort_order' => 1],
                ['name' => 'Home Safety', 'slug' => 'home-safety', 'description' => 'Keep your home safe with practical safety guides', 'color' => '#B45309', 'sort_order' => 2],
                ['name' => 'Smart Home', 'slug' => 'smart-home', 'description' => 'Smart home technology guides for everyday homeowners', 'color' => '#3B82F6', 'sort_order' => 3],
                ['name' => 'Energy Saving', 'slug' => 'energy-saving', 'description' => 'Save energy and reduce utility bills', 'color' => '#10B981', 'sort_order' => 4],
                ['name' => 'HVAC', 'slug' => 'hvac', 'description' => 'Heating, ventilation, and air conditioning guides', 'color' => '#6366F1', 'sort_order' => 5],
                ['name' => 'Plumbing', 'slug' => 'plumbing', 'description' => 'Plumbing maintenance and repair guides', 'color' => '#06B6D4', 'sort_order' => 6],
                ['name' => 'Roofing', 'slug' => 'roofing', 'description' => 'Roof care, maintenance, and inspection guides', 'color' => '#8B5CF6', 'sort_order' => 7],
                ['name' => 'Remodeling', 'slug' => 'remodeling', 'description' => 'Home renovation and remodeling guides', 'color' => '#EC4899', 'sort_order' => 8],
                ['name' => 'Healthy Home', 'slug' => 'healthy-home', 'description' => 'Indoor air quality, mold prevention, and healthy living', 'color' => '#14B8A6', 'sort_order' => 9],
                ['name' => 'Electrical Basics', 'slug' => 'electrical-basics', 'description' => 'Home electrical system guides for homeowners', 'color' => '#F59E0B', 'sort_order' => 10],
            ];
        }

        // Generic categories for other blogs
        return [
            ['name' => 'General', 'slug' => 'general', 'sort_order' => 1],
            ['name' => 'Guides', 'slug' => 'guides', 'sort_order' => 2],
            ['name' => 'Tips', 'slug' => 'tips', 'sort_order' => 3],
            ['name' => 'News', 'slug' => 'news', 'sort_order' => 4],
        ];
    }
}
