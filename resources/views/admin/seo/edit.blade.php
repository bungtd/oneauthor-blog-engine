@extends('layouts.admin')

@section('content')
<div class="max-w-3xl space-y-6">
    <h1 class="text-2xl font-bold text-gray-800">SEO Settings</h1>

    <form action="{{ route('admin.seo.update', $blog->blog_key) }}" method="POST" class="bg-white rounded-lg shadow p-6 space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label for="site_title" class="block text-sm font-medium text-gray-700 mb-1">Site Title</label>
            <input type="text" name="site_title" id="site_title" value="{{ old('site_title', $seoSetting->site_title ?? $blog->name) }}"
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('site_title') border-red-500 @enderror">
            <p class="text-xs text-gray-500 mt-1">Appears in browser tabs and search results.</p>
            @error('site_title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="site_description" class="block text-sm font-medium text-gray-700 mb-1">Site Description</label>
            <textarea name="site_description" id="site_description" rows="3"
                      class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('site_description') border-red-500 @enderror">{{ old('site_description', $seoSetting->site_description ?? '') }}</textarea>
            <p class="text-xs text-gray-500 mt-1">A brief description of your blog for search engines (150–160 characters recommended).</p>
            @error('site_description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="author_name" class="block text-sm font-medium text-gray-700 mb-1">Author Name</label>
            <input type="text" name="author_name" id="author_name" value="{{ old('author_name', $seoSetting->author_name ?? '') }}"
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('author_name') border-red-500 @enderror">
            <p class="text-xs text-gray-500 mt-1">Used for meta author tag and structured data.</p>
            @error('author_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="organization_name" class="block text-sm font-medium text-gray-700 mb-1">Organization Name</label>
            <input type="text" name="organization_name" id="organization_name" value="{{ old('organization_name', $seoSetting->organization_name ?? '') }}"
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('organization_name') border-red-500 @enderror">
            <p class="text-xs text-gray-500 mt-1">Used for Organization structured data (Schema.org).</p>
            @error('organization_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="default_og_image_id" class="block text-sm font-medium text-gray-700 mb-1">Default OG Image</label>
            <select name="default_og_image_id" id="default_og_image_id"
                    class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="">None</option>
                @foreach($media ?? [] as $m)
                    <option value="{{ $m->id }}" {{ old('default_og_image_id', $seoSetting->default_og_image_id ?? '') == $m->id ? 'selected' : '' }}>
                        {{ $m->original_filename }}
                    </option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">Fallback image when articles don't have a featured image.</p>
            @error('default_og_image_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="organization_logo_id" class="block text-sm font-medium text-gray-700 mb-1">Organization Logo</label>
            <select name="organization_logo_id" id="organization_logo_id"
                    class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="">None</option>
                @foreach($media ?? [] as $m)
                    <option value="{{ $m->id }}" {{ old('organization_logo_id', $seoSetting->organization_logo_id ?? '') == $m->id ? 'selected' : '' }}>
                        {{ $m->original_filename }}
                    </option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">Logo for Organization structured data.</p>
            @error('organization_logo_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="robots_txt" class="block text-sm font-medium text-gray-700 mb-1">Robots.txt Content</label>
            <textarea name="robots_txt" id="robots_txt" rows="6"
                      class="w-full border border-gray-300 rounded px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('robots_txt') border-red-500 @enderror"
                      placeholder="User-agent: *&#10;Allow: /&#10;Disallow: /admin/&#10;&#10;Sitemap: {{ url('/sitemap.xml') }}">{{ old('robots_txt', $seoSetting->robots_txt ?? '') }}</textarea>
            <p class="text-xs text-gray-500 mt-1">Custom robots.txt rules. Leave blank for defaults.</p>
            @error('robots_txt') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="pt-4 border-t border-gray-200">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded text-sm hover:bg-blue-700 transition">
                Save SEO Settings
            </button>
        </div>
    </form>
</div>
@endsection
