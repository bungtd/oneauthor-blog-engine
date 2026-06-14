@extends('layouts.admin')
@section('content')
<div class="max-w-3xl">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Edit Page</h1>
    <form action="{{ route('admin.pages.update',[$blog->blog_key,$page]) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-4">@csrf @method('PUT')
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Title</label><input type="text" name="title" value="{{ old('title',$page->title) }}" required class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Slug</label><input type="text" name="slug" value="{{ old('slug',$page->slug) }}" class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Content</label><textarea name="content_html" rows="12" required class="input font-mono text-sm">{{ old('content_html',$page->content_html) }}</textarea></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="input"><option value="draft" @selected(old('status',$page->status)==='draft')>Draft</option><option value="published" @selected(old('status',$page->status)==='published')>Published</option><option value="private" @selected(old('status',$page->status)==='private')>Private</option></select></div>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
</div>
@endsection
