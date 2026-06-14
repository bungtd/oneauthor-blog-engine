<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeoSetting;
use App\Models\Media;
use App\Services\BlogResolver;
use Illuminate\Http\Request;

class SeoController extends Controller
{
    public function edit()
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $seoSetting = SeoSetting::where('blog_id', $blog->id)->first()
            ?? new SeoSetting(['blog_id' => $blog->id]);

        // Get available media for logo/image selection
        $media = Media::where('blog_id', $blog->id)
            ->where('mime_type', 'like', 'image/%')
            ->orderBy('original_filename')
            ->get(['id', 'url', 'original_filename']);

        return view('admin.seo.edit', compact('seoSetting', 'media'));
    }

    public function update(Request $request)
    {
        $blog = app(BlogResolver::class)->currentOrFail();

        $validated = $request->validate([
            'site_title'           => 'required|string|max:120',
            'site_description'     => 'nullable|string|max:320',
            'default_og_image_id'  => 'nullable|exists:media,id',
            'organization_name'     => 'nullable|string|max:255',
            'organization_logo_id' => 'nullable|exists:media,id',
            'author_name'          => 'nullable|string|max:255',
            'robots_txt'           => 'nullable|string|max:2000',
        ]);

        $seoSetting = SeoSetting::where('blog_id', $blog->id)->first();

        if ($seoSetting) {
            $seoSetting->update($validated);
        } else {
            $validated['blog_id'] = $blog->id;
            SeoSetting::create($validated);
        }

        return redirect()->route('admin.seo.edit', ['blog_key' => $blog->blog_key])
            ->with('success', 'SEO settings updated.');
    }
}
