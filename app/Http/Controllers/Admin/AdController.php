<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdCode;
use App\Models\AdSpace;
use App\Models\Category;
use App\Models\Page;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class AdController extends Controller
{
    public function index()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $adCodes = AdCode::where('blog_id', $blog->id)
            ->with('adSpace:id,label,placement_key,page_type')
            ->latest()
            ->paginate(25);

        return view('admin.ads.index', compact('adCodes'));
    }

    public function create()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $adSpaces = AdSpace::where('blog_id', $blog->id)
            ->where('is_active', true)
            ->orderBy('page_type')
            ->orderBy('label')
            ->get();

        $categories = Category::where('blog_id', $blog->id)
            ->orderBy('name')
            ->get();

        $pages = Page::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->orderBy('title')
            ->get();

        $providers = ['adsense', 'custom', 'none'];
        $devices = ['all', 'desktop', 'mobile', 'tablet'];
        $pageTypes = ['home', 'article', 'category', 'search', 'page', 'custom'];
        $statuses = ['active', 'inactive'];

        return view('admin.ads.create', compact(
            'adSpaces', 'categories', 'pages', 'providers', 'devices', 'pageTypes', 'statuses'
        ));
    }

    public function store(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'adspace_id'   => 'required|exists:adspaces,id',
            'page_type'    => 'nullable|string|max:50',
            'page_id'      => 'nullable|exists:pages,id',
            'category_id'  => 'nullable|exists:categories,id',
            'provider'     => 'required|in:adsense,custom,none',
            'device'       => 'nullable|in:all,desktop,mobile,tablet',
            'ad_code'      => 'required|string',
            'status'       => 'required|in:active,inactive',
            'start_at'     => 'nullable|date',
            'end_at'       => 'nullable|date|after_or_equal:start_at',
            'notes'        => 'nullable|string|max:500',
        ]);

        AdCode::create([
            'blog_id'    => $blog->id,
            'adspace_id' => $validated['adspace_id'],
            'page_type'  => $validated['page_type'] ?? null,
            'page_id'    => $validated['page_id'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'provider'   => $validated['provider'],
            'device'     => $validated['device'] ?? 'all',
            'ad_code'    => $validated['ad_code'],
            'status'     => $validated['status'],
            'start_at'   => $validated['start_at'] ?? null,
            'end_at'     => $validated['end_at'] ?? null,
            'notes'      => $validated['notes'] ?? null,
        ]);

        return redirect()->route('admin.ads.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Ad code created.');
    }

    public function edit($blogKey, AdCode $adCode)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $adSpaces = AdSpace::where('blog_id', $blog->id)
            ->where('is_active', true)
            ->orderBy('page_type')
            ->orderBy('label')
            ->get();

        $categories = Category::where('blog_id', $blog->id)
            ->orderBy('name')
            ->get();

        $pages = Page::where('blog_id', $blog->id)
            ->where('status', 'published')
            ->orderBy('title')
            ->get();

        $providers = ['adsense', 'custom', 'none'];
        $devices = ['all', 'desktop', 'mobile', 'tablet'];
        $pageTypes = ['home', 'article', 'category', 'search', 'page', 'custom'];
        $statuses = ['active', 'inactive'];

        return view('admin.ads.edit', compact(
            'adCode', 'adSpaces', 'categories', 'pages', 'providers', 'devices', 'pageTypes', 'statuses'
        ));
    }

    public function update(Request $request, $blogKey, AdCode $adCode)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'adspace_id'   => 'required|exists:adspaces,id',
            'page_type'    => 'nullable|string|max:50',
            'page_id'      => 'nullable|exists:pages,id',
            'category_id'  => 'nullable|exists:categories,id',
            'provider'     => 'required|in:adsense,custom,none',
            'device'       => 'nullable|in:all,desktop,mobile,tablet',
            'ad_code'      => 'required|string',
            'status'       => 'required|in:active,inactive',
            'start_at'     => 'nullable|date',
            'end_at'       => 'nullable|date|after_or_equal:start_at',
            'notes'        => 'nullable|string|max:500',
        ]);

        $adCode->update([
            'adspace_id'  => $validated['adspace_id'],
            'page_type'   => $validated['page_type'] ?? null,
            'page_id'     => $validated['page_id'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'provider'    => $validated['provider'],
            'device'      => $validated['device'] ?? 'all',
            'ad_code'     => $validated['ad_code'],
            'status'      => $validated['status'],
            'start_at'    => $validated['start_at'] ?? null,
            'end_at'      => $validated['end_at'] ?? null,
            'notes'       => $validated['notes'] ?? null,
        ]);

        return redirect()->route('admin.ads.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Ad code updated.');
    }

    public function destroy($blogKey, AdCode $adCode)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $adCode->delete();

        return redirect()->route('admin.ads.index', ['blog_key' => $blog->blog_key])
            ->with('success', 'Ad code deleted.');
    }
}
