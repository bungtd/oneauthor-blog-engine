<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class PageController extends Controller
{
    protected BlogResolver $blogResolver;

    public function __construct(BlogResolver $blogResolver)
    {
        $this->blogResolver = $blogResolver;
    }

    /**
     * Show a published page by slug.
     */
    public function show(Request $request, string $slug = null)
    {
        $blog = $this->blogResolver->currentOrFail();

        $query = Page::where('blog_id', $blog->id)
            ->where('status', 'published');

        if ($slug) {
            $query->where('slug', $slug);
        }

        $page = $query->firstOrFail();

        return view('page', compact('blog', 'page'));
    }
}
