<?php

namespace Database\Factories;

use App\Models\Blog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BlogFactory extends Factory
{
    protected $model = Blog::class;

    public function definition(): array
    {
        $key = Str::slug($this->faker->unique()->words(2, true));
        return [
            'blog_key' => $key,
            'name' => $this->faker->company(),
            'domain' => $key . '.localhost',
            'language' => 'en',
            'country_target' => 'US',
            'timezone' => 'UTC',
            'theme_key' => 'default',
            'status' => 'active',
        ];
    }
}
