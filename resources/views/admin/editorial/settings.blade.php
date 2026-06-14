@extends('layouts.admin')
@section('content')
<div class="max-w-3xl">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Editorial Settings</h1>
    <form action="{{ route('admin.editorial.settings.update',$blog->blog_key) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-6">@csrf @method('PUT')

        <div class="border-b border-gray-100 pb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Publishing Policy</h3>
            <div class="space-y-3">
                @foreach([['human_review_required','Require Human Review Before Publishing',true],['auto_publish_enabled','Auto-Publish Articles (disable for safety)',false],['require_sources','Require Sources for All Articles',true],['require_internal_links','Require Internal Links When Available',true],['require_image_metadata','Require Image License/Source Metadata',true]] as [$name,$label,$default])
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $name }}" value="1" {{ $default?'checked':'' }} class="rounded"><span>{{ $label }}</span></label>
                @endforeach
            </div>
        </div>

        <div class="border-b border-gray-100 pb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Research Provider</h3>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm text-gray-700 mb-1">Provider</label><select name="research_provider" class="input"><option value="duckduckgo">DuckDuckGo (Free)</option><option value="tavily">Tavily</option><option value="brave">Brave Search</option><option value="serper">Serper</option></select></div>
                <div><label class="block text-sm text-gray-700 mb-1">API Key</label><input type="password" name="research_api_key" class="input" placeholder="Leave empty to keep current"></div>
                <div><label class="block text-sm text-gray-700 mb-1">Max Sources/Topic</label><input type="number" name="max_sources" value="3" class="input"></div>
                <div><label class="block text-sm text-gray-700 mb-1">Allowed Domains</label><input type="text" name="allowed_domains" class="input" placeholder="energy.gov, .edu, .org"></div>
            </div>
        </div>

        <div class="border-b border-gray-100 pb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Image Provider</h3>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm text-gray-700 mb-1">Provider</label><select name="image_provider" class="input"><option value="pexels">Pexels</option><option value="unsplash">Unsplash</option><option value="pixabay">Pixabay</option></select></div>
                <div><label class="block text-sm text-gray-700 mb-1">API Key</label><input type="password" name="image_api_key" class="input"></div>
                <label class="flex items-center gap-2 text-sm col-span-2"><input type="checkbox" name="generated_images_enabled" value="1" class="rounded"><span>Enable AI-Generated Images (disabled by default)</span></label>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Save Settings</button>
    </form>
</div>
@endsection
