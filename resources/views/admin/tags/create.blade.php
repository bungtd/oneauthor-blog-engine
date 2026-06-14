@extends('layouts.admin')
@section('content')
<div class="max-w-lg">
    <h1 class="text-xl font-bold text-gray-900 mb-6">Create Tags</h1>
    <form action="{{ route('admin.tags.store', $blog->blog_key) }}" method="POST" class="bg-white border border-gray-100 rounded-lg p-6 space-y-4">@csrf
        <div><label class="block text-sm font-medium text-gray-700 mb-1">Tag Names</label><textarea name="tags" rows="4" required class="input" placeholder="Enter tag names, separated by commas"></textarea><p class="text-xs text-gray-400 mt-1">Example: diy, home-safety, energy-tips</p></div>
        <button type="submit" class="btn btn-primary">Create Tags</button>
    </form>
</div>
@endsection
