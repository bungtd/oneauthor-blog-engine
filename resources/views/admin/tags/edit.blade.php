@extends('layouts.admin')
@section('content')
<div class="max-w-lg">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Edit Tag</h1>
    <form action="{{ route('admin.tags.update',[$blog->blog_key,$tag]) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-4">@csrf @method('PUT')
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Name</label><input type="text" name="name" value="{{ old('name',$tag->name) }}" required class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Slug</label><input type="text" name="slug" value="{{ old('slug',$tag->slug) }}" class="input"></div>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
</div>
@endsection
