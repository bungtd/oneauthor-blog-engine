@extends('layouts.admin')
@section('content')
<div class="max-w-lg">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Edit Media</h1>
    <form action="{{ route('admin.media.update',[$blog->blog_key,$media]) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-4">@csrf @method('PUT')
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Alt Text</label><input type="text" name="alt_text" value="{{ old('alt_text',$media->alt_text) }}" class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Caption</label><input type="text" name="caption" value="{{ old('caption',$media->caption) }}" class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Source URL</label><input type="url" name="source_url" value="{{ old('source_url',$media->source_url) }}" class="input"></div>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
</div>
@endsection
