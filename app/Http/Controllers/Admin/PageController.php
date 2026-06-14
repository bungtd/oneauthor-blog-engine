<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function index(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $query = Page::where('blog_id', $blog->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%'.$request->search.'%');
            });
        }

        $pages = $query->orderBy('title')->paginate(25);
        $statuses = ['published', 'draft', 'private'];

        return view('admin.pages.index', compact('pages', 'statuses'));
    }

    public function create()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        return view('admin.pages.create');
    }

    public function store(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255|unique:pages,slug,NULL,id,blog_id,'.$blog->id,
            'content_html'     => 'required|string',
            'status'           => 'required|in:published,draft,private',
            'meta_title'       => 'nullable|string|max:120',
            'meta_description' => 'nullable|string|max:320',
            'robots_meta'      => 'nullable|string|max:50',
        ]);

        $slug = $validated['slug'] ?: Str::slug($validated['title']);
        $baseSlug = $slug;
        $counter = 1;
        while (Page::where('blog_id', $blog->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $page = Page::create([
            'blog_id'          => $blog->id,
            'title'            => $validated['title'],
            'slug'             => $slug,
            'content_html'     => $validated['content_html'],
            'status'           => $validated['status'],
            'meta_title'       => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'robots_meta'      => $validated['robots_meta'] ?? null,
        ]);

        return redirect()->route('admin.pages.edit', ['blog_key' => $blog->blog_key, 'page' => $page])
            ->with('success', 'Page created.');
    }

    public function edit($blogKey, Page $page)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, $blogKey, Page $page)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255|unique:pages,slug,'.$page->id.',id,blog_id,'.$blog->id,
            'content_html'     => 'required|string',
            'status'           => 'required|in:published,draft,private',
            'meta_title'       => 'nullable|string|max:120',
            'meta_description' => 'nullable|string|max:320',
            'robots_meta'      => 'nullable|string|max:50',
        ]);

        $slug = $validated['slug'] ?: Str::slug($validated['title']);
        $baseSlug = $slug;
        $counter = 1;
        while (Page::where('blog_id', $blog->id)->where('slug', $slug)->where('id', '!=', $page->id)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $page->update([
            'title'            => $validated['title'],
            'slug'             => $slug,
            'content_html'     => $validated['content_html'],
            'status'           => $validated['status'],
            'meta_title'       => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'robots_meta'      => $validated['robots_meta'] ?? null,
        ]);

        return redirect()->route('admin.pages.edit', ['blog_key' => $blog->blog_key, 'page' => $page])
            ->with('success', 'Page updated.');
    }

    public function destroy($blogKey, Page $page)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $page->delete();

        return redirect()->route('admin.pages.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Page deleted.');
    }
}
