<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $categories = Category::where('blog_id', $blog->id)
            ->withCount('articles')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'slug'        => 'nullable|string|max:255|unique:categories,slug,NULL,id,blog_id,'.$blog->id,
            'description' => 'nullable|string|max:1000',
            'color'       => 'nullable|string|max:20',
            'sort_order'  => 'nullable|integer|min:0',
            'is_visible'  => 'boolean',
        ]);

        $slug = $validated['slug'] ?: Str::slug($validated['name']);
        $baseSlug = $slug;
        $counter = 1;
        while (Category::where('blog_id', $blog->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        Category::create([
            'blog_id'     => $blog->id,
            'name'        => $validated['name'],
            'slug'        => $slug,
            'description' => $validated['description'] ?? null,
            'color'       => $validated['color'] ?? null,
            'sort_order'  => $validated['sort_order'] ?? 0,
            'is_visible'  => $request->boolean('is_visible'),
        ]);

        return redirect()->route('admin.categories.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Category created.');
    }

    public function edit($blogKey, Category $category)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, $blogKey, Category $category)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'slug'        => 'nullable|string|max:255|unique:categories,slug,'.$category->id.',id,blog_id,'.$blog->id,
            'description' => 'nullable|string|max:1000',
            'color'       => 'nullable|string|max:20',
            'sort_order'  => 'nullable|integer|min:0',
            'is_visible'  => 'boolean',
        ]);

        $slug = $validated['slug'] ?: Str::slug($validated['name']);
        $baseSlug = $slug;
        $counter = 1;
        while (Category::where('blog_id', $blog->id)->where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $category->update([
            'name'        => $validated['name'],
            'slug'        => $slug,
            'description' => $validated['description'] ?? null,
            'color'       => $validated['color'] ?? null,
            'sort_order'  => $validated['sort_order'] ?? 0,
            'is_visible'  => $request->boolean('is_visible'),
        ]);

        return redirect()->route('admin.categories.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Category updated.');
    }

    public function destroy($blogKey, Category $category)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        // Optionally: prevent deletion if category has articles
        // if ($category->articles()->count() > 0) {
        //     return redirect()->route('admin.categories.index', ['blog_key' => $blog->blog_key])
        //         ->with('error', 'Cannot delete category with articles.');
        // }

        $category->delete();

        return redirect()->route('admin.categories.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Category deleted.');
    }
}
