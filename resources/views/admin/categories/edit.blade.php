@extends('layouts.admin')
@section('content')
<div class="max-w-lg">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Edit Category</h1>
    <form action="{{ route('admin.categories.update',[$blog->blog_key,$category]) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-4">@csrf @method('PUT')
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Name</label><input type="text" name="name" value="{{ old('name',$category->name) }}" required class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Slug</label><input type="text" name="slug" value="{{ old('slug',$category->slug) }}" class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="2" class="input">{{ old('description',$category->description) }}</textarea></div>
        <div class="flex gap-4"><label class="flex items-center text-sm"><input type="checkbox" name="is_visible" @checked(old('is_visible',$category->is_visible)) class="mr-2"> Visible</label></div>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
</div>
@endsection
