@extends('layouts.admin')
@section('content')
<div class="max-w-lg">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Upload Media</h1>
    <form action="{{ route('admin.media.store',$blog->blog_key) }}" method="POST" enctype="multipart/form-data" class="bg-white border border-gray-100 rounded-lg p-6 space-y-4">@csrf
        <div><label class="block text-sm font-medium text-gray-700 mb-1">File</label><input type="file" name="file" required class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Alt Text</label><input type="text" name="alt_text" class="input"></div>
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Caption</label><input type="text" name="caption" class="input"></div>
        <button type="submit" class="btn btn-primary">Upload</button>
    </form>
</div>
@endsection
