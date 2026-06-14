<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Services\BlogResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TagController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $tags = Tag::where('blog_id', $blog->id)
            ->withCount('articles')
            ->orderBy('name')
            ->paginate(50);

        return view('admin.tags.index', compact('tags'));
    }

    public function create()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        return view('admin.tags.create');
    }

    public function store(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'tags' => 'required|string',
        ]);

        $tagNames = array_map('trim', explode(',', $validated['tags']));
        $created = 0;

        foreach ($tagNames as $name) {
            if (empty($name)) {
                continue;
            }

            $slug = Str::slug($name);
            if (empty($slug)) {
                continue;
            }

            // Ensure uniqueness per blog
            $baseSlug = $slug;
            $counter = 1;
            while (Tag::where('blog_id', $blog->id)->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$counter++;
            }

            Tag::create([
                'blog_id' => $blog->id,
                'name'    => $name,
                'slug'    => $slug,
            ]);
            $created++;
        }

        return redirect()->route('admin.tags.index', ['blog_key' => $blog->blog_key])
            ->with('success', "{$created} tag(s) created.");
    }

    public function edit($blogKey, Tag $tag)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        return view('admin.tags.edit', compact('tag'));
    }

    public function update(Request $request, $blogKey, Tag $tag)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:tags,slug,'.$tag->id.',id,blog_id,'.$blog->id,
        ]);

        $slug = $validated['slug'] ?: Str::slug($validated['name']);
        $baseSlug = $slug;
        $counter = 1;
        while (Tag::where('blog_id', $blog->id)->where('slug', $slug)->where('id', '!=', $tag->id)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $tag->update([
            'name' => $validated['name'],
            'slug' => $slug,
        ]);

        return redirect()->route('admin.tags.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Tag updated.');
    }

    public function destroy($blogKey, Tag $tag)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $tag->articles()->detach();
        $tag->delete();

        return redirect()->route('admin.tags.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Tag deleted.');
    }
}
