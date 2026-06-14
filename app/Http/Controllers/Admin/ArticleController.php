<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $query = Article::where('blog_id', $blog->id)
            ->with('category', 'author');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%'.$request->search.'%')
                  ->orWhere('excerpt', 'like', '%'.$request->search.'%');
            });
        }

        $articles = $query->latest()->paginate(25);
        $categories = Category::where('blog_id', $blog->id)->orderBy('name')->get();
        $statuses = ['draft', 'scheduled', 'published', 'private', 'archived'];

        return view('admin.articles.index', compact('articles', 'categories', 'statuses'));
    }

    public function create()
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $categories = Category::where('blog_id', $blog->id)->orderBy('name')->get();
        $tags = Tag::where('blog_id', $blog->id)->orderBy('name')->get();

        return view('admin.articles.create', compact('categories', 'tags'));
    }

    public function store(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:articles,slug,NULL,id,blog_id,'.$blog->id,
            'category_id' => 'nullable|exists:categories,id',
            'content_html' => 'required|string',
            'excerpt' => 'nullable|string|max:500',
            'status' => 'required|in:draft,scheduled,published,private,archived',
            'meta_title' => 'nullable|string|max:120',
            'meta_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url',
            'robots_meta' => 'nullable|string|max:50',
            'is_featured' => 'boolean',
            'is_editor_pick' => 'boolean',
            'toc_enabled' => 'boolean',
            'tags' => 'nullable|string',
            'published_at' => 'nullable|date',
        ]);

        $slug = $validated['slug'] ?: Str::slug($validated['title']);

        // Ensure slug uniqueness per blog
        $baseSlug = $slug;
        $counter = 1;
        while (Article::where('blog_id', $blog->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $article = Article::create([
            'blog_id' => $blog->id,
            'author_id' => $request->user()->id,
            'title' => $validated['title'],
            'slug' => $slug,
            'category_id' => $validated['category_id'] ?? null,
            'content_html' => $validated['content_html'],
            'excerpt' => $validated['excerpt'] ?? null,
            'status' => $validated['status'],
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'robots_meta' => $validated['robots_meta'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_editor_pick' => $request->boolean('is_editor_pick'),
            'toc_enabled' => $request->boolean('toc_enabled'),
            'published_at' => $validated['status'] === 'published' ? ($validated['published_at'] ?? now()) : ($validated['published_at'] ?? null),
        ]);

        // Sync tags
        if ($request->filled('tags')) {
            $tagNames = array_map('trim', explode(',', $request->tags));
            $tagIds = [];
            foreach ($tagNames as $name) {
                $tag = Tag::firstOrCreate(
                    ['blog_id' => $blog->id, 'slug' => Str::slug($name)],
                    ['blog_id' => $blog->id, 'name' => $name, 'slug' => Str::slug($name)]
                );
                $tagIds[] = $tag->id;
            }
            $article->tags()->sync($tagIds);
        }

        return redirect()->route('admin.articles.edit', ['blog_key' => $blog->blog_key, 'article' => $article])
            ->with('success', 'Article created.');
    }

    public function edit($blogKey, Article $article)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        $categories = Category::where('blog_id', $blog->id)->orderBy('name')->get();
        $tags = Tag::where('blog_id', $blog->id)->orderBy('name')->get();
        $article->load('tags');

        return view('admin.articles.edit', compact('article', 'categories', 'tags'));
    }

    public function update(Request $request, $blogKey, Article $article)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:articles,slug,'.$article->id.',id,blog_id,'.$blog->id,
            'category_id' => 'nullable|exists:categories,id',
            'content_html' => 'required|string',
            'excerpt' => 'nullable|string|max:500',
            'status' => 'required|in:draft,scheduled,published,private,archived',
            'meta_title' => 'nullable|string|max:120',
            'meta_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url',
            'robots_meta' => 'nullable|string|max:50',
            'is_featured' => 'boolean',
            'is_editor_pick' => 'boolean',
            'toc_enabled' => 'boolean',
            'tags' => 'nullable|string',
            'published_at' => 'nullable|date',
        ]);

        $slug = $validated['slug'] ?: Str::slug($validated['title']);
        $baseSlug = $slug;
        $counter = 1;
        while (Article::where('blog_id', $blog->id)->where('slug', $slug)->where('id', '!=', $article->id)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $article->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'category_id' => $validated['category_id'] ?? null,
            'content_html' => $validated['content_html'],
            'excerpt' => $validated['excerpt'] ?? null,
            'status' => $validated['status'],
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'robots_meta' => $validated['robots_meta'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_editor_pick' => $request->boolean('is_editor_pick'),
            'toc_enabled' => $request->boolean('toc_enabled'),
            'published_at' => $validated['status'] === 'published' ? ($validated['published_at'] ?? $article->published_at ?? now()) : ($validated['published_at'] ?? null),
            'updated_content_at' => now(),
        ]);

        if ($request->filled('tags')) {
            $tagNames = array_map('trim', explode(',', $request->tags));
            $tagIds = [];
            foreach ($tagNames as $name) {
                $tag = Tag::firstOrCreate(
                    ['blog_id' => $blog->id, 'slug' => Str::slug($name)],
                    ['blog_id' => $blog->id, 'name' => $name, 'slug' => Str::slug($name)]
                );
                $tagIds[] = $tag->id;
            }
            $article->tags()->sync($tagIds);
        }

        return redirect()->route('admin.articles.edit', ['blog_key' => $blog->blog_key, 'article' => $article])
            ->with('success', 'Article updated.');
    }

    public function destroy($blogKey, Article $article)
    {
        $article->delete();
        return redirect()->route('admin.articles.index', ['blog_key' => $blogKey])
            ->with('success', 'Article deleted.');
    }

    public function preview($blogKey, Article $article)
    {
        $blog = app(BlogResolver::class)->currentOrFail();
        return view('admin.articles.preview', compact('article', 'blog'));
    }
}
