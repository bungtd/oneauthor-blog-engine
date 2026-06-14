@extends('layouts.admin')
@section('content')
<div class="max-w-3xl">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Create Page</h1>
    <form action="{{ route('admin.pages.store',$blog->blog_key) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-4">@csrf
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Title</label><input type="text" name="title" required class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Slug</label><input type="text" name="slug" class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Content</label><textarea name="content_html" rows="12" required class="input font-mono text-sm"></textarea></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="input"><option value="draft">Draft</option><option value="published">Published</option><option value="private">Private</option></select></div>
        <button type="submit" class="btn btn-primary">Create</button>
    </form>
</div>
@endsection
